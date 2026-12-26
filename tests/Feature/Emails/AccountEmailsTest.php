<?php

namespace Tests\Feature\Emails;

use App\Models\User;
use App\Services\EmailCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ReadsEmails;
use Tests\TestCase;

class AccountEmailsTest extends TestCase
{
    use ReadsEmails, RefreshDatabase;

    public function test_signing_up_sends_a_code_then_one_welcome(): void
    {
        $this->travelTo('2026-12-26 09:20:00');
        $this->post(route('register.store'), [
            'name' => "Bisi O'Neil", 'email' => 'bisi@example.com', 'password' => 'a-Long-pass-1', 'password_confirmation' => 'a-Long-pass-1',
            'business_name' => "Bisi's Bakes", 'phone' => '08031234567', 'terms' => true,
        ])->assertSessionHasNoErrors();

        [$subject] = $this->subjects();
        $this->assertMatchesRegularExpression('/^\d{6} is your windsms code$/', $subject);
        $code = substr($subject, 0, 6);
        $this->assertSays($this->email($subject, 'bisi@example.com'), 'Hi Bisi,', $code, '15 minutes');

        $this->post(route('verification.code'), ['code' => $code])->assertSessionHasNoErrors();
        $welcome = $this->email('Welcome to windsms, Bisi', 'bisi@example.com');
        $this->assertLinksTo($welcome, route('dashboard'));
        $this->assertSays($welcome, 'Top up your wallet', '24 to 72 hours');
    }

    public function test_a_new_address_is_confirmed_again_without_a_second_welcome(): void
    {
        $user = User::factory()->create(['welcomed_at' => now()]);
        $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => 'new@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();

        $subjects = array_values(array_filter($this->subjects(), fn ($subject) => str_ends_with($subject, 'is your windsms code')));
        $this->assertCount(1, $subjects);
        $this->email($subjects[0], 'new@example.com');

        $this->post(route('verification.code'), ['code' => substr($subjects[0], 0, 6)])->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertStringNotContainsString('Welcome', implode($this->subjects()));
    }

    public function test_a_mail_failure_does_not_break_sign_up(): void
    {
        $user = User::factory()->unverified()->create();
        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('Mail server is down'));

        $this->assertFalse(app(EmailCodeService::class)->send($user));
        $this->assertSame(0, app(EmailCodeService::class)->secondsUntilResend($user));
    }

    public function test_resetting_a_password(): void
    {
        $this->travelTo('2026-12-26 09:20:00');
        $user = User::factory()->create(['name' => 'Bisi Adeyemi']);
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

        $email = $this->email('Reset your windsms password', $user->email);
        $this->assertSays($email, 'Hi Bisi,', '60 minutes');
        preg_match('#https?://\S+/reset-password/\S+#', $email->getTextBody(), $link);
        $this->assertLinksTo($email, $link[0]);
        $this->get($link[0])->assertOk();

        preg_match('#reset-password/(\w+)#', $link[0], $token);
        $this->post(route('password.update'), ['token' => $token[1], 'email' => $user->email, 'password' => 'a-Long-pass-1', 'password_confirmation' => 'a-Long-pass-1'])
            ->assertSessionHasNoErrors();

        $changed = $this->email('Your windsms password was changed', $user->email);
        $this->assertSays($changed, '26 Dec 2026, 9:20 AM');
        $this->assertLinksTo($changed, route('password.request'));
    }

    public function test_changing_a_password_in_settings(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put(route('user-password.update'), ['current_password' => 'password', 'password' => 'a-Long-pass-1', 'password_confirmation' => 'a-Long-pass-1'])
            ->assertSessionHasNoErrors();

        $this->email('Your windsms password was changed', $user->email);
    }
}
