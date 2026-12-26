<?php

namespace Tests\Feature;

use App\Jobs\SubmitSmsBatch;
use App\Jobs\TrackSmsBatch;
use App\Models\ApiKey;
use App\Models\ApiRequest;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\CampaignLog;
use App\Models\IdempotencyKey;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\User;
use App\Models\WalletEntry;
use App\Services\Admin\OverviewService;
use App\Services\Api\ApiKeys;
use App\Services\CampaignProgressService;
use App\Services\Sms\DeliveryTracker;
use App\Services\Sms\Providers\FakeSmsProvider;
use App\Services\Sms\SmsService;
use App\Services\Wallet\WalletService;
use App\Support\Api\ApiErrors;
use App\Support\Api\Examples;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeveloperApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ApiKey $live;

    private ApiKey $test;

    private string $liveSecret;

    private string $testSecret;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0)); // Promo messages wait at night.
        Http::preventStrayRequests();
        Notification::fake();
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 600);
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_CORPORATE, 500);
        $this->user = User::factory()->create();
        $this->app->make(WalletService::class)->adjust($this->user, 100_000, 'Test money');
        SenderId::create(['user_id' => $this->user->id, 'sender_id' => 'Kadunafoods', 'purpose' => 'x', 'status' => 'approved', 'approved_at' => now()]);
        [$this->live, $this->liveSecret] = $this->app->make(ApiKeys::class)->create($this->user, 'live', 'Server');
        [$this->test, $this->testSecret] = $this->app->make(ApiKeys::class)->create($this->user, 'test', 'Laptop');
    }

    private function api(string $method, string $path, array $body = [], ?string $key = null, array $headers = []): TestResponse
    {
        return $this->json($method, "/api/v1/{$path}", $body, $headers + ['Authorization' => 'Bearer '.($key ?? $this->liveSecret)]);
    }

    private function body(array $changes = []): array
    {
        return $changes + ['to' => '08031234567', 'text' => 'Hello', 'from' => 'Kadunafoods'];
    }

    private function wallet(): array
    {
        $user = $this->user->fresh();

        return [$user->wallet_balance_kobo, $user->wallet_held_kobo];
    }

    private function assertRefused(TestResponse $response, string $code, ?string $param = null): void
    {
        [$status, $type] = ApiErrors::ALL[$code];
        $response->assertStatus($status)->assertJsonPath('error.code', $code)->assertJsonPath('error.type', $type);
        $this->assertSame($param, $response->json('error.param'));
        $this->assertNotEmpty($response->json('error.message'));
        $this->assertSame($response->headers->get('X-Request-Id'), $response->json('error.request_id'));
        $this->assertStringEndsWith("/docs/errors#{$code}", $response->json('error.doc_url'));
    }

    public function test_a_live_send_is_held_queued_sent_and_charged(): void
    {
        $response = $this->api('POST', 'messages', $this->body(['to' => ['0803 123 4567', '+234 802 123 4567', '2348031234567'], 'reference' => 'order-1']));

        $response->assertStatus(202)->assertJson(['object' => 'send', 'mode' => 'live', 'recipients' => 2, 'duplicates_removed' => 1, 'total_kobo' => 1200, 'balance_after_kobo' => 98_800, 'reference' => 'order-1'])
            ->assertJsonPath('messages.0.to', '+2348031234567');
        $this->assertSame([98_800, 1200], $this->wallet()); // The fake supplier has it, but no report yet.

        $id = $response->json('messages.0.id');
        $this->api('GET', "messages/{$id}")->assertOk()->assertJson(['id' => $id, 'status' => 'sent', 'billing' => 'held', 'send_id' => $response->json('id'), 'reference' => 'order-1']);

        $this->travel(60)->seconds();
        TrackSmsBatch::dispatchSync(SmsBatch::sole());

        $this->api('GET', "messages/{$id}")->assertJson(['status' => 'delivered', 'billing' => 'charged', 'failure_reason' => null]);
        $this->assertSame([98_800, 0], $this->wallet());
    }

    public function test_test_keys_run_the_whole_way_but_touch_neither_money_nor_reports(): void
    {
        config(['sms.fake' => false, 'sms.smslive247_api_key' => 'x']); // Like production: a real supplier must not be reached.
        $before = WalletEntry::count();

        $response = $this->api('POST', 'messages', $this->body(['to' => ['08031234567', '08031234599', '08031234588']]), $this->testSecret)->assertStatus(202)->assertJson(['mode' => 'test', 'total_kobo' => 1800, 'balance_after_kobo' => 100_000]);
        $this->travel(60)->seconds();
        TrackSmsBatch::dispatchSync(SmsBatch::withTests()->sole());

        $got = collect($response->json('messages'))->map(fn ($m) => $this->api('GET', "messages/{$m['id']}", key: $this->testSecret)->assertOk()->json());
        $this->assertSame(['delivered', 'undelivered', 'undelivered'], $got->pluck('status')->all());
        $this->assertSame([null, 'phone_off', 'dnd'], $got->pluck('failure_reason')->all());
        $this->assertSame(['none'], $got->pluck('billing')->unique()->values()->all());

        $this->assertSame([100_000, 0], $this->wallet());
        $this->assertSame($before, WalletEntry::count());
        $this->assertSame(0, CampaignLog::count());
        $this->assertSame(0, SmsBatch::count());

        config(['sms.fake' => true]); // When fake sends do count, test ones still must not.
        $this->assertSame(0, $this->app->make(OverviewService::class)->figures('today')['messages']['total']);
        $this->actingAs($this->user)->get('/single-sms')->assertInertia(fn ($page) => $page->has('messages.data', 0));

        // Neither mode can see the other.
        $this->assertRefused($this->api('GET', 'messages/'.$got[0]['id']), 'resource_not_found');
        $this->api('GET', 'messages')->assertJsonCount(0, 'data');
        $this->api('GET', 'messages', key: $this->testSecret)->assertJsonCount(3, 'data');
    }

    public function test_test_mode_works_before_a_sender_id_is_approved(): void
    {
        SenderId::create(['user_id' => $this->user->id, 'sender_id' => 'Waiting', 'purpose' => 'x', 'status' => 'pending']);

        $this->api('POST', 'messages', $this->body(['from' => 'Waiting', 'route' => 'corporate']), $this->testSecret)->assertStatus(202);
        $this->api('POST', 'messages', ['to' => '08031234567', 'text' => 'Hi'], $this->testSecret)->assertStatus(202)->assertJsonPath('from', 'windsms');
        $this->assertRefused($this->api('POST', 'messages', $this->body(['from' => 'Waiting'])), 'sender_id_not_approved', 'from');
        $this->assertRefused($this->api('POST', 'messages', $this->body(['from' => 'Nobody']), $this->testSecret), 'sender_id_not_approved', 'from');
    }

    public static function badSends(): array
    {
        return [
            'no text' => [['text' => ' '], 'message_empty', 'text'],
            'long text' => [['text' => str_repeat('a', 460)], 'message_too_long', 'text'],
            'huge text' => [['text' => str_repeat('é', 200_000)], 'message_too_long', 'text'],
            'text is a list' => [['text' => ['a']], 'validation_failed', 'text'],
            'no number' => [['to' => []], 'validation_failed', 'to'],
            'a map' => [['to' => ['a' => '08031234567']], 'validation_failed', 'to'],
            'nested' => [['to' => [['08031234567']]], 'validation_failed', 'to[0]'],
            'foreign' => [['to' => '+14155550100'], 'invalid_phone_number', 'to'],
            'second is short' => [['to' => ['08031234567', '0803123']], 'invalid_phone_number', 'to[1]'],
            'all bad, skipping' => [['to' => ['123'], 'skip_invalid' => true], 'invalid_phone_number', 'to[0]'],
            'skip is text' => [['skip_invalid' => 'yes'], 'validation_failed', 'skip_invalid'],
            'too many' => [['to' => array_fill(0, 1001, '08031234567')], 'too_many_recipients', 'to'],
            'route' => [['route' => 'pigeon'], 'validation_failed', 'route'],
            'reference' => [['reference' => str_repeat('a', 65)], 'validation_failed', 'reference'],
            'not corporate' => [['route' => 'corporate'], 'sender_id_not_corporate', 'from'],
            'no name' => [['from' => null], 'validation_failed', 'from'],
        ];
    }

    #[DataProvider('badSends')]
    public function test_a_wrong_send_is_refused_with_its_code_and_costs_nothing(array $changes, string $code, string $param): void
    {
        $this->assertRefused($this->api('POST', 'messages', $this->body($changes)), $code, $param);
        $this->assertSame([100_000, 0], $this->wallet());
        $this->assertSame(0, SmsBatch::count());
    }

    public function test_bad_numbers_can_be_skipped(): void
    {
        $this->api('POST', 'messages', $this->body(['to' => ['0803123', '08031234567', '+14155550100'], 'skip_invalid' => true]))->assertStatus(202)
            ->assertJsonPath('recipients', 1)
            ->assertJsonPath('skipped', [
                ['param' => 'to[0]', 'to' => '0803123', 'reason' => 'too_short'],
                ['param' => 'to[2]', 'to' => '+14155550100', 'reason' => 'foreign'],
            ]);
    }

    public function test_the_wallet_must_cover_all_of_it_and_not_be_frozen(): void
    {
        $many = array_map(fn ($i) => '0803'.str_pad((string) $i, 7, '0', STR_PAD_LEFT), range(1, 200));
        $response = $this->api('POST', 'messages', $this->body(['to' => $many]));
        $this->assertRefused($response, 'insufficient_balance');
        $response->assertJsonPath('error.balance_kobo', 100_000)->assertJsonPath('error.required_kobo', 120_000);

        $this->user->forceFill(['wallet_frozen_at' => now()])->save();
        $this->assertRefused($this->api('POST', 'messages', $this->body()), 'wallet_frozen');
        $this->assertSame(0, SmsBatch::count());
    }

    public function test_the_daily_limits_hold(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->travel(2)->seconds();
            $this->api('POST', 'messages', $this->body())->assertStatus(202);
        }

        $this->assertRefused($this->api('POST', 'messages', $this->body(['to' => ['08021234567', '08031234567']])), 'daily_number_limit', 'to');
        $this->assertSame(10, CampaignLog::count());

        config(['api.new_account.messages_daily' => 11]);
        $two = $this->body(['to' => ['08021234567', '08021234568']]);
        $this->assertRefused($this->api('POST', 'messages', $two), 'daily_account_limit');

        $this->user->forceFill(['api_limit_lifted_at' => now()])->save();
        $this->api('POST', 'messages', $two)->assertStatus(202);

        $this->user->forceFill(['api_limit_lifted_at' => null])->save();
        $this->live->forceFill(['created_at' => now()->subDays(8)])->save();
        $this->travel(2)->seconds();
        $this->api('POST', 'messages', $two)->assertStatus(202);
    }

    public function test_a_route_without_a_price_is_closed(): void
    {
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 0);
        $this->assertRefused($this->api('POST', 'messages', $this->body()), 'route_not_priced', 'route');
        $this->api('GET', 'pricing')->assertExactJson(['object' => 'pricing', 'currency' => 'NGN', 'routes' => ['promotional' => ['price_per_page_kobo' => null], 'corporate' => ['price_per_page_kobo' => 500]]]);
    }

    public function test_promo_messages_wait_for_morning_and_corporate_ones_do_not(): void
    {
        SenderId::sole()->update(['corporate_approved_at' => now()]);
        Queue::fake();

        foreach ([[22, 1], [6, 0]] as [$hour, $days]) {
            $this->travelTo(now('Africa/Lagos')->setTime($hour, 0));
            $morning = now('Africa/Lagos')->addDays($days)->setTime(8, 0)->utc()->format('Y-m-d\TH:i:s\Z');
            $response = $this->api('POST', 'messages', $this->body())->assertStatus(202)->assertJsonPath('scheduled_for', $morning);
            $this->api('GET', 'messages/'.$response->json('messages.0.id'))->assertJson(['status' => 'queued', 'scheduled_for' => $morning]);
        }

        Queue::assertPushed(SubmitSmsBatch::class, fn ($job) => $job->delay !== null && $job->queue === 'sms-api');
        $this->api('POST', 'messages', $this->body(['route' => 'corporate']))->assertJsonPath('scheduled_for', null);
        Queue::assertPushed(SubmitSmsBatch::class, fn ($job) => $job->delay === null && $job->queue === 'sms-urgent');
        $this->api('POST', 'messages', $this->body(), $this->testSecret)->assertJsonPath('scheduled_for', null);
    }

    public function test_messages_waiting_for_morning_stop_and_refund_if_the_account_is_stopped(): void
    {
        Queue::fake();

        foreach (['wallet_frozen_at', 'api_disabled_at'] as $reason) {
            $this->travelTo(now()->addDay()->setTime(22, 0));
            $this->api('POST', 'messages', $this->body())->assertStatus(202);
            $batch = SmsBatch::latest('id')->first();
            $this->user->forceFill([$reason => now()])->save();

            $this->travel(5)->hours();
            (new SubmitSmsBatch($batch))->handle(...$this->tools());
            $this->assertSame('queued', $batch->refresh()->status->value); // Too early.

            $this->travel(5)->hours();
            (new SubmitSmsBatch($batch))->handle(...$this->tools());
            $this->assertSame('failed', $batch->refresh()->status->value);
            $this->assertSame([100_000, 0], $this->wallet());
            $this->user->forceFill([$reason => null])->save();
        }
    }

    private function tools(): array
    {
        return array_map($this->app->make(...), [SmsService::class, DeliveryTracker::class, CampaignProgressService::class]);
    }

    public function test_only_promo_messages_are_tried_again_and_not_for_long(): void
    {
        SenderId::sole()->update(['corporate_approved_at' => now()]);
        Queue::fake();
        $this->mock(SmsService::class, function ($mock) {
            $fake = new FakeSmsProvider;
            $mock->shouldReceive('resolveProvider')->andReturn($fake);
            $mock->shouldReceive('provider')->andThrow(new \InvalidArgumentException('Down for now'));
        });

        foreach ([['promotional', 4], ['corporate', 1]] as [$route, $tries]) {
            $this->travelTo(now()->addDay()->setTime(12, 0));
            $this->api('POST', 'messages', $this->body(['route' => $route]))->assertStatus(202);
            $batch = SmsBatch::latest('id')->first();
            $started = now();

            for ($i = 0; $i < 10 && $batch->refresh()->status->value === 'queued'; $i++) {
                $this->travelTo($batch->next_action_at ?? now());
                (new SubmitSmsBatch($batch))->handle(...$this->tools());
            }

            $this->assertSame(['failed', $tries], [$batch->status->value, $batch->submit_attempts], $route);
            $this->assertLessThanOrEqual(15, $started->diffInMinutes(now()));
        }

        $this->assertSame([100_000, 0], $this->wallet());
    }

    public function test_lost_jobs_of_api_and_test_messages_are_picked_up(): void
    {
        Queue::fake();
        $this->api('POST', 'messages', $this->body())->assertStatus(202);
        $this->api('POST', 'messages', $this->body(), $this->testSecret)->assertStatus(202);
        Queue::fake();

        $this->artisan('sms:sync-batches');
        Queue::assertNothingPushed();

        $this->travel(5)->minutes();
        $this->artisan('sms:sync-batches');
        Queue::assertPushed(SubmitSmsBatch::class, 2);
    }

    public function test_the_same_idempotency_key_sends_once(): void
    {
        $header = ['Idempotency-Key' => 'order-1'];
        $first = $this->api('POST', 'messages', $this->body(), headers: $header)->assertStatus(202);
        $again = $this->api('POST', 'messages', $this->body(), headers: $header)->assertStatus(202)->assertHeader('Idempotent-Replayed', 'true');

        $this->assertSame($first->getContent(), $again->getContent());
        $this->assertSame(1, SmsBatch::count());
        $this->assertSame([99_400, 600], $this->wallet());
        $this->assertStringNotContainsString('2348031234567', (string) \DB::table('idempotency_keys')->value('response'));

        $this->assertRefused($this->api('POST', 'messages', $this->body(['text' => 'Other']), headers: $header), 'idempotency_key_reused', 'Idempotency-Key');

        // Each mode has its own keys, and one is forgotten after a day.
        $this->api('POST', 'messages', $this->body(['text' => 'Other']), $this->testSecret, $header)->assertStatus(202)->assertHeaderMissing('Idempotent-Replayed');
        $this->travel(25)->hours();
        $this->api('POST', 'messages', $this->body(['text' => 'Other']), headers: $header)->assertStatus(202)->assertHeaderMissing('Idempotent-Replayed');
        $this->assertSame(2, SmsBatch::count());
    }

    public function test_an_idempotency_key_survives_a_refusal_and_waits_for_a_running_request(): void
    {
        $header = ['Idempotency-Key' => 'order-1'];
        $this->assertRefused($this->api('POST', 'messages', $this->body(['text' => '']), headers: $header), 'message_empty', 'text');
        $this->assertSame(0, IdempotencyKey::count());
        $this->api('POST', 'messages', $this->body(), headers: $header)->assertStatus(202);

        IdempotencyKey::sole()->update(['status' => null, 'response' => null]);
        $this->assertRefused($this->api('POST', 'messages', $this->body(), headers: $header), 'idempotency_key_in_use');

        $this->travel(2)->minutes(); // The first one died.
        $this->api('POST', 'messages', $this->body(), headers: $header)->assertStatus(202);
        $this->assertRefused($this->api('POST', 'messages', $this->body(), headers: ['Idempotency-Key' => str_repeat('a', 256)]), 'validation_failed', 'Idempotency-Key');
    }

    public function test_keys_that_should_not_work_do_not(): void
    {
        $this->assertRefused($this->json('GET', '/api/v1/balance'), 'missing_api_key');
        $this->assertRefused($this->api('GET', 'balance', key: 'wsk_live_nope'), 'invalid_api_key');
        $this->assertRefused($this->api('GET', 'balance?key='.$this->liveSecret), 'key_in_url');
        $this->assertRefused($this->api('GET', 'balance', headers: ['Origin' => 'https://shop.example.com']), 'live_key_in_browser');
        $this->api('GET', 'balance', key: $this->testSecret, headers: ['Origin' => 'http://localhost'])->assertOk()->assertHeaderMissing('Access-Control-Allow-Origin');

        $this->user->forceFill(['api_disabled_at' => now()])->save();
        $this->assertRefused($this->api('GET', 'balance'), 'api_disabled');
        $this->user->forceFill(['api_disabled_at' => null, 'email_verified_at' => null])->save();
        $this->assertRefused($this->api('GET', 'balance'), 'email_not_verified');

        $this->live->update(['revoked_at' => now()]);
        $this->assertRefused($this->api('GET', 'balance'), 'key_revoked');
        $this->assertDatabaseMissing('api_keys', ['hash' => $this->liveSecret]);
    }

    public function test_guessing_keys_is_slowed_down_without_stopping_good_ones(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->api('GET', 'balance', key: 'wrong')->assertStatus(401);
        }

        $response = $this->api('GET', 'balance', key: 'wrong');
        $this->assertRefused($response, 'rate_limited');
        $response->assertHeader('Retry-After');
        $this->api('GET', 'balance')->assertOk();
    }

    public function test_unknown_paths_and_bodies_answer_in_the_same_shape(): void
    {
        $this->assertRefused($this->api('GET', 'nothing'), 'route_not_found');
        $this->assertRefused($this->api('DELETE', 'balance'), 'route_not_found');
        $broken = fn (string $body, string $type) => $this->call('POST', '/api/v1/messages', server: ['HTTP_AUTHORIZATION' => "Bearer {$this->liveSecret}", 'CONTENT_TYPE' => $type], content: $body);
        $this->assertRefused($broken('{"to":', 'application/json'), 'invalid_json');
        $this->assertRefused($broken('to=08031234567', 'application/x-www-form-urlencoded'), 'invalid_json');

        // Suppliers' callbacks keep their own answers.
        $this->postJson('/api/v1/webhooks/sms/kudisms/wrong')->assertNotFound()->assertJsonMissingPath('error');
    }

    public function test_something_breaking_says_nothing_about_why(): void
    {
        $this->mock(SmsService::class)->shouldReceive('resolveProvider')->andThrow(new \RuntimeException('secret detail'));
        $response = $this->api('POST', 'messages', $this->body(), headers: ['Idempotency-Key' => 'a']);
        $this->assertRefused($response, 'internal_error');
        $this->assertStringNotContainsString('secret detail', $response->getContent());
        $this->assertSame(0, IdempotencyKey::count());
        $this->assertSame([100_000, 0], $this->wallet());
    }

    public function test_requests_are_counted_for_the_account_across_keys(): void
    {
        $this->freezeTime();
        $this->api('GET', 'balance')->assertHeader('RateLimit-Limit', '20')->assertHeader('RateLimit-Remaining', '19')->assertHeader('RateLimit-Reset');

        for ($i = 0; $i < 19; $i++) {
            $this->api('GET', 'pricing', key: $this->testSecret)->assertOk();
        }

        $response = $this->api('GET', 'balance');
        $this->assertRefused($response, 'rate_limited');
        $response->assertHeader('Retry-After', '1')->assertHeader('RateLimit-Remaining', '0');
        $this->api('GET', 'balance')->assertStatus(429);
        $this->assertSame(1, ApiRequest::where('error_code', 'rate_limited')->count()); // Not one for each.
        $this->travel(2)->seconds();
        $this->api('GET', 'balance')->assertOk();
    }

    public function test_messages_can_be_filtered_and_paged(): void
    {
        $this->api('POST', 'messages', $this->body(['to' => ['08031234567', '08021234567', '08011234567'], 'reference' => 'a']));
        $this->travel(1)->hours();
        $this->api('POST', 'messages', $this->body(['reference' => 'b']));
        CampaignLog::create(['user_id' => $this->user->id, 'phone_number' => '08031234567', 'message_sent' => 'From the dashboard', 'status' => 'sent']);

        $page = $this->api('GET', 'messages?limit=3')->assertJsonCount(3, 'data')->assertJsonPath('has_more', true)->assertJsonPath('data.0.reference', 'b');
        $this->api('GET', 'messages?limit=3&cursor='.$page->json('next_cursor'))->assertJsonCount(1, 'data')->assertJsonPath('has_more', false)->assertJsonPath('next_cursor', null);

        $count = fn (string $filter) => $this->api('GET', "messages?{$filter}")->assertOk()->json('data');
        $this->travel(2)->seconds();
        $this->assertCount(3, $count('reference=a'));
        $this->assertCount(2, $count('to=%2B2348031234567'));
        $this->assertCount(3, $count('send_id='.$count('reference=a')[0]['send_id']));
        $this->assertCount(4, $count('status=sent&route=promotional'));
        $this->assertCount(0, $count('status=delivered'));
        $this->assertCount(1, $count('created_after='.now()->subMinutes(5)->utc()->format('Y-m-d\TH:i:s\Z')));
        $this->assertCount(3, $count('created_before='.now()->subMinutes(5)->utc()->format('Y-m-d\TH:i:s\Z')));

        foreach (['limit=0' => 'limit', 'limit=101' => 'limit', 'cursor=nope' => 'cursor', 'status=lost' => 'status', 'to=123' => 'to', 'created_after=soon-ish' => 'created_after'] as $query => $param) {
            $this->travel(1)->seconds();
            $this->assertRefused($this->api('GET', "messages?{$query}"), 'validation_failed', $param);
        }
    }

    public function test_nobody_sees_another_accounts_things(): void
    {
        $id = $this->api('POST', 'messages', $this->body())->json('messages.0.id');
        $other = User::factory()->create();
        [, $secret] = $this->app->make(ApiKeys::class)->create($other, 'live', 'Other');

        $this->assertRefused($this->api('GET', "messages/{$id}", key: $secret), 'resource_not_found');
        $this->assertRefused($this->api('GET', 'sender-ids/'.SenderId::sole()->public_id, key: $secret), 'resource_not_found');
        $this->api('GET', 'messages', key: $secret)->assertJsonCount(0, 'data');
        $this->assertRefused($this->api('GET', "messages?cursor={$id}", key: $secret), 'validation_failed', 'cursor');
    }

    public function test_an_estimate_costs_nothing(): void
    {
        $this->api('POST', 'messages/estimate', ['to' => ['08031234567', '08021234567'], 'text' => 'Order ₦500'])->assertOk()
            ->assertJson(['pages' => 1, 'encoding' => 'unicode', 'characters' => 10, 'characters_left_on_page' => 60, 'total_kobo' => 1200, 'balance_covers_it' => true]);
        $this->assertSame(0, SmsBatch::count());
    }

    public function test_sender_ids_can_be_requested_and_brands_cannot(): void
    {
        $response = $this->api('POST', 'sender-ids', ['name' => 'BisiBakes', 'purpose' => 'Offers'])->assertCreated()->assertJson(['name' => 'BisiBakes', 'status' => 'pending', 'review_time' => '24 to 72 hours']);
        $this->api('GET', 'sender-ids/'.$response->json('id'))->assertJson(['status' => 'pending', 'corporate' => false]);
        $this->api('GET', 'sender-ids')->assertJsonCount(2, 'data')->assertJsonPath('shared_sender_id', null);

        $this->assertRefused($this->api('POST', 'sender-ids', ['name' => 'GTBank', 'purpose' => 'Alerts']), 'sender_id_protected', 'name');
        $this->assertRefused($this->api('POST', 'sender-ids', ['name' => 'BisiBakes', 'purpose' => 'Offers']), 'validation_failed', 'name');
        $this->assertRefused($this->api('POST', 'sender-ids', ['name' => 'Much too long', 'purpose' => 'Offers']), 'validation_failed', 'name');
        $this->assertRefused($this->api('POST', 'sender-ids', ['name' => 'Fine']), 'validation_failed', 'purpose');
    }

    public function test_the_request_log_hides_numbers_and_secrets(): void
    {
        $this->api('POST', 'messages', $this->body(['text' => 'Call 0803 999 8888']));
        $this->api('POST', 'webhook-endpoints', ['url' => 'https://shop.example.com/hook'])->assertCreated();
        $this->api('GET', 'messages?to=%2B2348031234567');
        $this->api('GET', 'balance', key: 'wsk_live_'.str_repeat('a', 40));

        $log = ApiRequest::orderBy('id')->get();
        $this->assertCount(3, $log);
        $this->assertSame(['POST', '/v1/messages', 202, 'live'], [$log[0]->method, $log[0]->path, $log[0]->status, $log[0]->mode]);
        $all = $log->toJson();

        foreach (['8031234567', '9998888', '999 8888', substr($this->liveSecret, 9), 'Bearer'] as $private) {
            $this->assertStringNotContainsString($private, $all);
        }

        $this->assertStringContainsString('+234803***4567', $log[0]->response_body);
        $this->assertStringContainsString('whsec_***', $log[1]->response_body);

        $this->travel(8)->days();
        $this->artisan('api:tidy', ['--old' => true]);
        $this->assertNull($log[0]->fresh()->response_body);
        $this->travel(30)->days();
        $this->artisan('api:tidy', ['--old' => true]);
        $this->assertSame(0, ApiRequest::count());
    }

    public function test_a_thousand_numbers_go_out_in_the_batches_the_supplier_takes(): void
    {
        $this->app->make(WalletService::class)->adjust($this->user, 1_000_000, 'More');
        Queue::fake();
        $many = array_map(fn ($i) => '0803'.str_pad((string) $i, 7, '0', STR_PAD_LEFT), range(1, 1000));

        $this->api('POST', 'messages', $this->body(['to' => $many]))->assertStatus(202)->assertJsonCount(1000, 'messages')->assertJsonPath('total_kobo', 600_000);
        $this->assertSame([500, 500], SmsBatch::pluck('recipient_count')->all());
        $this->assertSame(1000, CampaignLog::distinct()->count('public_id'));
        $this->assertStringContainsString('and 980 more', ApiRequest::sole()->request_body);
    }

    public function test_the_examples_in_the_docs_have_the_fields_of_real_answers(): void
    {
        $send = $this->api('POST', 'messages', $this->body());
        $endpoint = $this->api('POST', 'webhook-endpoints', ['url' => 'https://shop.example.com/hook']);
        $id = $endpoint->json('id');
        $real = [
            [Examples::SEND, $send],
            [Examples::ESTIMATE, $this->api('POST', 'messages/estimate', $this->body())],
            [Examples::MESSAGE, $this->api('GET', 'messages/'.$send->json('messages.0.id'))],
            [Examples::MESSAGES, $this->api('GET', 'messages')],
            [Examples::BALANCE, $this->api('GET', 'balance')],
            [Examples::PRICING, $this->api('GET', 'pricing')],
            [Examples::SENDER_ID, $this->api('GET', 'sender-ids/'.SenderId::sole()->public_id)],
            [Examples::SENDER_IDS, $this->api('GET', 'sender-ids')],
            [Examples::NEW_SENDER_ID, $this->api('POST', 'sender-ids', ['name' => 'Another', 'purpose' => 'Offers'])],
            [Examples::NEW_ENDPOINT, $endpoint],
            [Examples::ENDPOINT, $this->api('GET', "webhook-endpoints/{$id}")],
            [Examples::ENDPOINTS, $this->api('GET', 'webhook-endpoints')],
            [Examples::DELETED, $this->api('DELETE', "webhook-endpoints/{$id}")],
        ];

        foreach ($real as [$example, $response]) {
            $this->assertEqualsCanonicalizing(array_keys($example), array_keys($response->json()), json_encode($example));
        }
    }

    public function test_the_dashboard_still_sends_on_the_spot(): void
    {
        $this->actingAs($this->user)->post(route('single-sms.store'), ['route' => 'promotional', 'sender_id' => 'Kadunafoods', 'recipient_type' => 'manual', 'phone_number' => '08031234567', 'message' => 'Hi'])->assertSessionHasNoErrors();

        $batch = SmsBatch::sole();
        $this->assertSame(['dashboard', 'submitted', null], [$batch->source, $batch->status->value, $batch->send_id]);
        $this->assertNull($batch->logs()->sole()->public_id);
    }
}
