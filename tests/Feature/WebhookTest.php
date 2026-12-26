<?php

namespace Tests\Feature;

use App\Jobs\DeliverWebhook;
use App\Jobs\SubmitSmsBatch;
use App\Jobs\TrackSmsBatch;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use App\Notifications\WebhookSwitchedOff;
use App\Services\Api\ApiKeys;
use App\Services\Api\EventRecorder;
use App\Services\Api\PublicAddress;
use App\Services\Api\WebhookEndpoints;
use App\Services\SenderIdService;
use App\Services\Sms\DeliveryTracker;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $secret;

    /** @var string[] what looking up any domain finds */
    private array $found = ['93.184.215.14'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0));
        Http::preventStrayRequests();
        Notification::fake();
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 600);
        $this->user = User::factory()->create();
        $this->app->make(WalletService::class)->adjust($this->user, 100_000, 'Test money');
        SenderId::create(['user_id' => $this->user->id, 'sender_id' => 'Kadunafoods', 'purpose' => 'x', 'status' => 'approved', 'approved_at' => now()]);
        [, $this->secret] = $this->app->make(ApiKeys::class)->create($this->user, 'live', 'Server');
        $this->app->bind(PublicAddress::class, fn () => new class($this->found) extends PublicAddress
        {
            public function __construct(private array &$found) {}

            protected function lookUp(string $host): array
            {
                return $this->found;
            }
        });
    }

    private function endpoint(array $changes = [], string $mode = 'live'): WebhookEndpoint
    {
        return $this->app->make(WebhookEndpoints::class)->create($this->user, $mode, $changes + ['url' => 'https://shop.example.com/hook']);
    }

    private function send(array $to = ['08031234567'])
    {
        return $this->postJson('/api/v1/messages', ['to' => $to, 'text' => 'Hello', 'from' => 'Kadunafoods', 'reference' => 'order-1'], ['Authorization' => "Bearer {$this->secret}"])->assertStatus(202);
    }

    public function test_each_change_is_sent_signed_with_the_message_as_it_is(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $endpoint = $this->endpoint();
        $this->send(['08031234567', '08031234599']);
        $this->travel(60)->seconds();
        TrackSmsBatch::dispatchSync(SmsBatch::sole());

        $this->assertSame(['message.delivered' => 1, 'message.sent' => 2, 'message.undelivered' => 1], WebhookEvent::pluck('type')->countBy()->sortKeys()->all());
        $this->assertSame(4, WebhookDelivery::where('status', 'delivered')->count());

        Http::assertSent(function ($request) use ($endpoint) {
            [$id, $time, $body] = [$request->header('webhook-id')[0], $request->header('webhook-timestamp')[0], $request->body()];
            $expected = 'v1,'.base64_encode(hash_hmac('sha256', "{$id}.{$time}.{$body}", base64_decode(substr($endpoint->secret, 6)), true));
            $this->assertSame($expected, $request->header('webhook-signature')[0]);
            $this->assertSame('application/json', $request->header('Content-Type')[0]);
            $data = $request->data();
            $this->assertSame([$id, 'live', 'order-1'], [$data['id'], $data['mode'], $data['data']['reference']]);

            return $data['type'] === 'message.delivered' && $data['data']['status'] === 'delivered' && $data['data']['billing'] === 'charged';
        });
        Http::assertSent(fn ($request) => $request->data()['type'] === 'message.undelivered' && $request->data()['data']['failure_reason'] === 'phone_off' && $request->data()['data']['billing'] === 'refunded');
    }

    public function test_only_what_was_asked_for_in_the_right_mode_is_sent(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $this->endpoint(mode: 'test');
        $this->endpoint(['events' => ['message.delivered']]);
        $this->endpoint()->update(['enabled' => false]);

        $this->send();
        $this->assertSame(0, WebhookEvent::count());

        $this->travel(60)->seconds();
        TrackSmsBatch::dispatchSync(SmsBatch::sole());
        $this->assertSame(['message.delivered'], WebhookEvent::pluck('type')->all());
        Http::assertSentCount(1);
    }

    public function test_messages_that_fail_or_are_never_confirmed_are_announced(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $this->endpoint(['events' => ['message.failed', 'message.unconfirmed']]);
        $tracker = $this->app->make(DeliveryTracker::class);

        $this->send();
        $tracker->giveUp(SmsBatch::sole());
        $this->assertSame(['message.unconfirmed'], WebhookEvent::pluck('type')->all());
        Http::assertSent(fn ($request) => $request->data()['data']['status'] === 'unconfirmed' && $request->data()['data']['billing'] === 'charged');

        Queue::fake([SubmitSmsBatch::class]);
        $this->send(['08031234599']);
        $tracker->failed(SmsBatch::latest('id')->first(), 'Refused');
        $this->assertSame(1, WebhookEvent::where('type', 'message.failed')->count());
        Http::assertSent(fn ($request) => $request->data()['data']['status'] === 'failed' && $request->data()['data']['billing'] === 'refunded');
    }

    public function test_dashboard_messages_and_other_customers_stay_out_of_it(): void
    {
        $this->endpoint();
        $this->actingAs($this->user)->post(route('single-sms.store'), ['route' => 'promotional', 'sender_id' => 'Kadunafoods', 'recipient_type' => 'manual', 'phone_number' => '08031234567', 'message' => 'Hi'])->assertSessionHasNoErrors();
        $this->assertSame(0, WebhookEvent::count());
    }

    public function test_a_failing_server_is_tried_for_about_a_day(): void
    {
        Http::fake(['*' => Http::response("Broken \xff\0", 500)]);
        Queue::fake();
        $delivery = $this->app->make(EventRecorder::class)->test($this->endpoint());
        $started = now();
        $waits = [];

        while ($delivery->refresh()->status === 'pending') {
            $before = now();
            $this->travelTo($delivery->next_attempt_at);
            $waits[] = (int) $before->diffInSeconds(now());
            (new DeliverWebhook($delivery->id))->handle($this->app->make(PublicAddress::class));
        }

        $this->assertSame([0, 5, 300, 1800, 7200, 18000, 36000, 36000], $waits);
        $this->assertSame(['failed', 8, 500], [$delivery->status, $delivery->attempts, $delivery->status_code]);
        $this->assertStringStartsWith('Broken', $delivery->response);
        $this->assertGreaterThan(27, $started->diffInHours(now()));

        // Sent again by hand.
        Http::swap(new Factory);
        Http::fake(['*' => Http::response('', 204)]);
        $this->app->make(WebhookEndpoints::class)->resend($delivery);
        (new DeliverWebhook($delivery->id))->handle($this->app->make(PublicAddress::class));
        $this->assertSame('delivered', $delivery->refresh()->status);
        $this->assertNull(WebhookEndpoint::sole()->failing_since);
    }

    public function test_a_delivery_is_never_made_twice_at_once_and_lost_ones_are_found(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        Queue::fake();
        $delivery = $this->app->make(EventRecorder::class)->test($this->endpoint());
        $delivery->update(['next_attempt_at' => now()->addMinutes(2)]); // Another worker has it.
        (new DeliverWebhook($delivery->id))->handle($this->app->make(PublicAddress::class));
        Http::assertNothingSent();

        Queue::fake();
        $this->travel(5)->minutes();
        $this->artisan('api:tidy');
        Queue::assertPushedOn('webhooks', DeliverWebhook::class);
    }

    public function test_an_endpoint_that_only_fails_for_days_is_switched_off(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));
        Queue::fake();
        $endpoint = $this->endpoint();

        foreach ([0, 4, 2] as $days) {
            $this->travel($days)->days();
            $this->assertTrue($endpoint->refresh()->enabled);
            $delivery = $this->app->make(EventRecorder::class)->test($endpoint);
            (new DeliverWebhook($delivery->id))->handle($this->app->make(PublicAddress::class));
        }

        $this->assertFalse($endpoint->refresh()->enabled);
        $this->assertSame('No answer in time.', $delivery->refresh()->response);
        Notification::assertSentToTimes($this->user, WebhookSwitchedOff::class, 1);
        $this->assertStringContainsString('shop.example.com', (string) (new WebhookSwitchedOff($endpoint))->toMail($this->user)->render());

        $this->app->make(WebhookEndpoints::class)->update($endpoint, ['enabled' => true]);
        $this->assertNull($endpoint->refresh()->failing_since);
    }

    public function test_the_old_secret_also_signs_for_a_day(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $endpoint = $this->endpoint();
        $this->app->make(WebhookEndpoints::class)->rotate($endpoint);
        $this->app->make(EventRecorder::class)->test($endpoint);
        $this->travel(25)->hours();
        $this->app->make(EventRecorder::class)->test($endpoint);

        $counts = Http::recorded()->map(fn ($pair) => count(explode(' ', $pair[0]->header('webhook-signature')[0])))->all();
        $this->assertSame([2, 1], $counts);
    }

    public static function badAddresses(): array
    {
        return array_map(fn ($url) => [$url], [
            'ftp://shop.example.com', 'shop.example.com', 'http://shop.example.com/live-needs-https', 'https://localhost/a', 'https://127.0.0.1/a', 'https://2130706433/', 'https://0x7f.1/',
            'https://[::1]/', 'https://10.0.0.5/', 'https://redis/', 'https://user:pass@shop.example.com/', 'https://shop.example.com:8000/', 'https://shop.example.com:6379/', '',
        ]);
    }

    #[DataProvider('badAddresses')]
    public function test_addresses_we_should_not_call_are_refused(string $url): void
    {
        $this->postJson('/api/v1/webhook-endpoints', ['url' => $url], ['Authorization' => "Bearer {$this->secret}"])->assertStatus(422)->assertJsonPath('error.param', 'url');
    }

    public function test_a_domain_that_points_inside_is_never_called(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        Queue::fake();
        $endpoint = $this->endpoint();

        foreach ([[], ['10.0.0.5'], ['127.0.0.1'], ['169.254.169.254'], ['100.64.0.1'], ['172.17.0.1'], ['93.184.215.14', '192.168.1.1'], ['::1'], ['fd00::1'], ['::ffff:10.0.0.1'], ['64:ff9b::a00:1'], ['2002:a00:1::'], ['0.0.0.0'], ['224.0.0.1']] as $this->found) {
            $delivery = $this->app->make(EventRecorder::class)->test($endpoint);
            (new DeliverWebhook($delivery->id))->handle($this->app->make(PublicAddress::class));
            $this->assertStringContainsString('public internet address', $delivery->refresh()->response, json_encode($this->found));
        }

        Http::assertNothingSent();
        $this->assertTrue(PublicAddress::isPublic('2606:4700::1111'));
        $this->assertTrue(PublicAddress::isPublic('8.8.8.8'));
    }

    public function test_the_account_is_told_about_sender_ids_money_and_holds(): void
    {
        Queue::fake();
        $this->endpoint();
        $service = $this->app->make(SenderIdService::class);
        $sender = SenderId::create(['user_id' => $this->user->id, 'sender_id' => 'BisiBakes', 'purpose' => 'x', 'status' => 'pending']);
        $service->approveSenderId($sender);
        $service->approveSenderId($sender->fresh()); // Pressed twice.
        $sender = $sender->fresh();
        $service->setCorporate($sender, true);
        $service->setCorporate($sender, false);
        $service->rejectSenderId($sender, 'No');
        $this->user->update(['low_balance_kobo' => 99_900]);
        $this->app->make(WalletService::class)->hold($this->user->id, 600, 'x');

        $this->assertSame(['balance.low' => 1, 'sender_id.approved' => 2, 'sender_id.rejected' => 1], WebhookEvent::pluck('type')->countBy()->sortKeys()->all());
        $this->assertSame('No', json_decode(WebhookEvent::where('type', 'sender_id.rejected')->sole()->payload)->data->rejection_reason);
    }

    public function test_endpoints_are_managed_through_the_api(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $call = function (string $method, string $path = '', array $body = []) {
            return $this->json($method, "/api/v1/webhook-endpoints{$path}", $body, ['Authorization' => "Bearer {$this->secret}"]);
        };
        $made = $call('POST', '', ['url' => 'https://shop.example.com/hook'])->assertCreated();
        $this->assertStringStartsWith('whsec_', $made->json('secret'));
        $this->assertSame(EventRecorder::TYPES, $made->json('events'));
        $path = '/'.$made->json('id');

        $call('GET', $path)->assertOk()->assertJsonMissingPath('secret');
        $call('PATCH', $path, ['events' => ['message.sent', 'nonsense']])->assertStatus(422);
        $call('PATCH', $path, ['events' => ['message.sent']])->assertOk()->assertJsonPath('events', ['message.sent']);
        $call('POST', "{$path}/test")->assertStatus(202)->assertJsonPath('type', 'webhook.test');
        Http::assertSentCount(1);
        $call('PATCH', $path, ['enabled' => false])->assertJsonPath('enabled', false);
        $call('POST', "{$path}/test")->assertStatus(422);
        $call('DELETE', $path)->assertOk()->assertJsonPath('deleted', true);
        $call('GET', $path)->assertNotFound();
        $this->assertSame(0, WebhookDelivery::count());

        for ($i = 0; $i < 5; $i++) {
            $this->endpoint();
        }

        $call('POST', '', ['url' => 'https://shop.example.com/hook'])->assertStatus(422);
    }
}
