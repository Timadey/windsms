<?php

namespace Tests\Feature;

use App\Enums\SmsBatchStatus;
use App\Enums\SmsRoute;
use App\Jobs\SendCampaignSms;
use App\Jobs\SubmitSmsBatch;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignDraft;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Providers\AppServiceProvider;
use App\Services\CampaignProgressService;
use App\Services\MessageMixer;
use App\Services\MessageRenderer;
use App\Services\SingleSmsService;
use App\Services\Sms\DeliveryTracker;
use App\Services\Sms\SmsService;
use App\Services\Wallet\SmsBillingService;
use App\Services\Wallet\TopUpService;
use App\Services\Wallet\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use ZipArchive;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Notification::fake();
        $this->travelTo(now('Africa/Lagos')->setTime(12, 0));
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 500);
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_CORPORATE, 900);
        $this->user = User::factory()->create();
        $this->app->make(WalletService::class)->adjust($this->user, 100_000, 'Test money');
    }

    private function topUp(): Transaction
    {
        return Transaction::create([
            'user_id' => $this->user->id, 'type' => Transaction::TYPE_WALLET_TOP_UP, 'amount_kobo' => 500_000, 'fee_kobo' => 0,
            'description' => 'Top up', 'status' => 'pending', 'payment_method' => 'paystack', 'reference' => 'WS-SECURITY',
        ]);
    }

    private function webhook(string $key, array $data = [])
    {
        $body = json_encode(['event' => 'charge.success', 'data' => $data + [
            'reference' => 'WS-SECURITY', 'status' => 'success', 'amount' => 500_000, 'currency' => 'NGN',
            'authorization' => ['authorization_code' => 'AUTH_reusable'], 'customer' => ['email' => 'payer@example.com'],
        ]]);

        return $this->call('POST', '/api/v1/webhooks/paystack/subscription', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, $key),
        ], $body);
    }

    private function campaign(array $changes = []): Campaign
    {
        return Campaign::create($changes + [
            'user_id' => $this->user->id, 'name' => 'Menu', 'message' => 'Hello', 'spintax_message' => 'Hello', 'sender_id' => 'BISI',
            'status' => 'scheduled', 'recipient_type' => 'manual', 'phone_numbers' => ['08030000001'], 'total_recipients' => 1, 'dispatch_at' => now(),
        ]);
    }

    public function test_nobody_can_forge_a_payment_while_the_paystack_key_is_missing(): void
    {
        $this->topUp();

        foreach ([null, ''] as $missing) {
            config(['services.paystack.secret' => $missing]);
            $this->webhook('')->assertStatus(503);
        }

        $this->assertSame(100_000, $this->user->fresh()->wallet_balance_kobo);
    }

    public function test_only_genuine_webhooks_are_logged_and_without_card_or_customer_details(): void
    {
        $this->topUp();
        config(['services.paystack.secret' => 'sk']);
        $file = tempnam(sys_get_temp_dir(), 'paystack');
        config(['logging.channels.paystack.path' => $file, 'logging.channels.paystack.level' => 'info']);

        $this->webhook('wrong')->assertForbidden();
        $this->assertSame('', file_get_contents($file));

        $this->webhook('sk')->assertOk();
        $kept = file_get_contents($file);
        unlink($file);
        $this->assertStringContainsString('WS-SECURITY', $kept);
        $this->assertStringNotContainsString('AUTH_reusable', $kept);
        $this->assertStringNotContainsString('payer@example.com', $kept);
    }

    public function test_a_payment_without_a_currency_is_not_credited(): void
    {
        $this->topUp();
        $paid = ['data' => ['reference' => 'WS-SECURITY', 'status' => 'success', 'amount' => 500_000]];

        $this->assertFalse(app(TopUpService::class)->confirm($paid)['success']);
        $this->assertSame(100_000, $this->user->fresh()->wallet_balance_kobo);
    }

    public function test_changing_the_password_signs_out_other_devices(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))->assertOk();

        // Changed somewhere else.
        $this->user->update(['password' => 'another-password']);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_device_that_changes_the_password_stays_signed_in(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))->assertOk();
        $this->put(route('user-password.update'), [
            'current_password' => 'password', 'password' => 'another-password', 'password_confirmation' => 'another-password',
        ])->assertSessionHasNoErrors();

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_changing_the_email_needs_the_password(): void
    {
        $this->actingAs($this->user);
        $form = ['name' => 'Bisi', 'email' => 'new@example.com'];

        $this->patch(route('profile.update'), $form)->assertSessionHasErrors('current_password');
        $this->patch(route('profile.update'), $form + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertNotSame('new@example.com', $this->user->fresh()->email);

        $this->patch(route('profile.update'), $form + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $this->user->fresh()->email);
    }

    public function test_nobody_can_make_themselves_an_admin(): void
    {
        $this->actingAs($this->user)->patch(route('profile.update'), ['name' => 'Bisi', 'email' => $this->user->email, 'is_admin' => true]);
        $this->user->fresh()->fill(['is_admin' => true])->save();

        $this->assertFalse($this->user->fresh()->is_admin);
    }

    public function test_a_campaign_does_not_go_out_under_a_name_that_lost_its_approval(): void
    {
        $sender = SenderId::factory()->create(['user_id' => $this->user->id, 'sender_id' => 'BISI', 'status' => 'approved']);
        $waiting = $this->campaign();
        $sender->reject('Belongs to someone else');

        SendCampaignSms::dispatchSync($waiting);

        $this->assertSame('paused', $waiting->fresh()->status);
        $this->assertSame(0, CampaignLog::count());
        $this->assertSame([100_000, 0], [$this->user->fresh()->wallet_balance_kobo, $this->user->fresh()->wallet_held_kobo]);

        $this->actingAs($this->user)->post(route('campaigns.restart', $waiting))->assertSessionHas('error');
        $this->assertSame('paused', $waiting->fresh()->status);
    }

    public function test_money_already_held_comes_back_when_a_name_loses_its_approval(): void
    {
        $campaign = $this->campaign(['status' => 'processing']);
        app(SmsBillingService::class)->holdCampaign($campaign);
        $this->assertGreaterThan(0, $this->user->fresh()->wallet_held_kobo);

        SendCampaignSms::dispatchSync($campaign);

        $this->assertSame([100_000, 0], [$this->user->fresh()->wallet_balance_kobo, $this->user->fresh()->wallet_held_kobo]);
    }

    public function test_someone_elses_or_a_promo_only_name_is_never_allowed(): void
    {
        SenderId::factory()->create(['user_id' => User::factory()->create()->id, 'sender_id' => 'GTBANK', 'status' => 'approved', 'corporate_approved_at' => now()]);
        SenderId::factory()->create(['user_id' => $this->user->id, 'sender_id' => 'BISI', 'status' => 'approved', 'corporate_approved_at' => null]);
        [$promo, $corporate] = [SmsRoute::Promotional, SmsRoute::Corporate];

        $this->assertFalse(SenderId::allows($this->user->id, 'GTBANK', $promo));
        $this->assertTrue(SenderId::allows($this->user->id, 'BISI', $promo));
        $this->assertFalse(SenderId::allows($this->user->id, 'BISI', $corporate));
        $this->assertTrue(SenderId::allows($this->user->id, SenderId::SHARED, $promo));
        $this->assertFalse(SenderId::allows($this->user->id, SenderId::SHARED, $corporate));
    }

    public function test_a_test_message_cannot_use_a_name_that_lost_its_approval(): void
    {
        CampaignDraft::of($this->user)->put(['message' => 'Hello', 'recipient_type' => 'all', 'sender_id' => 'BISI', 'route' => 'promotional']);

        $this->actingAs($this->user)->post(route('campaigns.create.test'), ['phone' => '08030000001'])->assertSessionHasErrors('phone');
        $this->assertSame(0, CampaignLog::count());
    }

    public function test_single_messages_have_the_same_length_limit_as_campaigns(): void
    {
        $this->actingAs($this->user)->post(route('single-sms.store'), [
            'route' => 'promotional', 'recipient_type' => 'manual', 'phone_number' => '08030000001', 'message' => str_repeat('a', 5000),
        ])->assertSessionHasErrors('message');
    }

    public function test_the_ai_mixer_has_a_daily_limit(): void
    {
        $this->mock(MessageMixer::class)->shouldReceive('mix')->andReturn([['text' => 'Hi', 'keep' => true]]);
        CampaignDraft::of($this->user)->put(['message' => 'Hello', 'recipient_type' => 'all']);
        $this->actingAs($this->user);

        for ($i = 0; $i < 100; $i++) {
            $this->post(route('campaigns.create.mix'))->assertRedirect();
            $this->travel(7)->seconds();
        }

        $this->post(route('campaigns.create.mix'))->assertStatus(429);
        $this->post(route('campaigns.create.mix'), [], ['X-Inertia' => 'true'])->assertRedirect()->assertSessionHas('error');
    }

    public function test_sign_ups_from_one_place_are_limited(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post(route('register.store'), [])->assertSessionHasErrors();
        }

        $this->post(route('register.store'), [])->assertStatus(429);
    }

    public function test_pages_carry_security_headers_and_inline_scripts_match_the_policy(): void
    {
        $page = $this->get('https://localhost/login')->assertOk();

        $page->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy')->assertHeader('Strict-Transport-Security');
        $this->assertSame(1, preg_match("/script-src 'self' 'nonce-([^']+)';/", $page->headers->get('Content-Security-Policy'), $m));

        preg_match_all('/<script(?![^>]*\bsrc=)[^>]*>/', $page->getContent(), $inline);
        foreach ($inline[0] as $tag) {
            $this->assertStringContainsString("nonce=\"{$m[1]}\"", $tag);
        }
    }

    public function test_reset_links_ignore_a_forged_address_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://sms.example.com']);
        (new AppServiceProvider($this->app))->boot();
        URL::setRequest(Request::create('https://evil.example/forgot-password'));

        $mail = (new ResetPasswordLink('token'))->toMail($this->user);

        $this->assertStringStartsWith('https://sms.example.com/', $mail->viewData['resetUrl']);
    }

    public function test_unexpected_errors_do_not_reach_the_customer(): void
    {
        Queue::fake();
        $this->mock(SingleSmsService::class)->shouldReceive('sendSingleSms')->andThrow(new \RuntimeException('SQLSTATE secret detail'));

        $this->actingAs($this->user)->post(route('single-sms.store'), [
            'route' => 'promotional', 'recipient_type' => 'manual', 'phone_number' => '08030000001', 'message' => 'Hi',
        ])->assertSessionHas('error', 'Something went wrong on our side. Please try again.');
    }

    public function test_a_spreadsheet_that_unpacks_to_something_enormous_is_refused(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'bomb').'.xlsx';
        for ($i = 0; $i < 11; $i++) {
            // A new one for each part, as the whole would not fit in memory.
            $zip = new ZipArchive;
            $zip->open($path, ZipArchive::CREATE);
            $zip->addFromString("xl/part{$i}.xml", str_repeat('0', 10_000_000));
            $zip->close();
        }
        $this->assertLessThan(5_000_000, filesize($path));

        $this->actingAs($this->user)->post(route('subscribers.import.store'), [
            'source' => 'file', 'file' => new UploadedFile($path, 'contacts.xlsx', null, null, true),
        ])->assertSessionHasErrors('file');
        unlink($path);
    }

    public function test_the_account_with_a_public_password_is_never_made_in_production(): void
    {
        $this->app['env'] = 'production';
        (new DatabaseSeeder)->run();

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_people_cannot_open_or_change_what_belongs_to_others(): void
    {
        $campaign = $this->campaign(['status' => 'paused']);
        $group = $this->user->tags()->create(['name' => 'VIP']);
        $contact = $this->user->subscribers()->create(['phone_number' => '08030000001', 'name' => 'Ada']);
        $sender = SenderId::factory()->create(['user_id' => $this->user->id, 'sender_id' => 'BISI', 'status' => 'pending']);
        $this->topUp();
        $this->actingAs(User::factory()->create());

        foreach (['campaigns.show', 'campaigns.sent', 'campaigns.report'] as $page) {
            $this->get(route($page, $campaign))->assertForbidden();
        }
        $this->post(route('campaigns.restart', $campaign))->assertForbidden();
        $this->post(route('campaigns.resend', $campaign))->assertForbidden();
        $this->get(route('tags.show', $group))->assertForbidden();
        $this->delete(route('tags.destroy', $group))->assertForbidden();
        $this->delete(route('tags.remove', [$group, $contact]))->assertForbidden();
        $this->put(route('subscribers.update', $contact), ['phone_number' => '08030000002'])->assertForbidden();
        $this->delete(route('subscribers.destroy', $contact))->assertForbidden();
        $this->get(route('sender-ids.show', $sender))->assertForbidden();
        $this->delete(route('sender-ids.destroy', $sender))->assertForbidden();
        $this->get(route('billing.top-up.show', 'WS-SECURITY'))->assertNotFound();
        $this->post(route('subscribers.store'), ['phone_number' => '08030000003', 'tag_ids' => [$group->id]])->assertSessionHasErrors('tag_ids.0');
        $this->put(route('campaigns.create.who.save'), ['recipient_type' => 'tags', 'tag_ids' => [$group->id]])->assertSessionHasErrors('tag_ids.0');

        foreach (['admin.sender-ids.index', 'admin.pricing.index', 'admin.settings.index'] as $page) {
            $this->assertContains($this->get(route($page))->status(), [401, 403]);
        }
        $this->post(route('admin.sender-ids.approve', $sender));
        $this->assertSame('pending', $sender->fresh()->status);
    }

    public function test_a_queued_batch_is_refunded_when_its_name_loses_approval(): void
    {
        Queue::fake();
        $sender = SenderId::factory()->create(['user_id' => $this->user->id, 'sender_id' => 'BISI', 'status' => 'approved']);
        $campaign = $this->campaign(['status' => 'processing']);
        SendCampaignSms::dispatchSync($campaign);
        (new SendCampaignSms($campaign))->handle(...array_map(app(...), [MessageRenderer::class, SmsService::class, CampaignProgressService::class, SmsBillingService::class]));
        $batch = SmsBatch::sole();
        $sender->reject('Belongs to someone else');

        (new SubmitSmsBatch($batch))->handle(app(SmsService::class), app(DeliveryTracker::class), app(CampaignProgressService::class));

        $this->assertSame(SmsBatchStatus::Failed, $batch->fresh()->status);
        $this->assertSame([100_000, 0], [$this->user->fresh()->wallet_balance_kobo, $this->user->fresh()->wallet_held_kobo]);
    }

    public function test_two_customers_cannot_both_be_approved_for_one_name(): void
    {
        $first = SenderId::factory()->create(['user_id' => $this->user->id, 'sender_id' => 'GT Bank', 'status' => 'approved']);
        $second = SenderId::factory()->create(['user_id' => User::factory()->create()->id, 'sender_id' => 'gtbank', 'status' => 'pending']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => now()]));

        $this->post(route('admin.sender-ids.approve', $second))->assertSessionHas('error');
        $this->assertSame('pending', $second->fresh()->status);

        $first->reject('Not theirs');
        $this->post(route('admin.sender-ids.approve', $second))->assertSessionHas('success');
        $this->assertSame('approved', $second->fresh()->status);
    }
}
