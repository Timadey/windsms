<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Notifications\WelcomeMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailCodeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->user = User::factory()->unverified()->create();
        $this->actingAs($this->user);
    }

    private function sendCode(): string
    {
        $this->post(route('verification.send'));

        return $this->latestCode();
    }

    private function latestCode(): string
    {
        return Notification::sent($this->user->fresh(), EmailVerificationCode::class)->last()->code;
    }

    public function test_the_emailed_code_confirms_the_address(): void
    {
        $code = $this->sendCode();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));

        $this->post(route('verification.code'), ['code' => $code])->assertRedirect(route('dashboard'));

        $this->assertTrue($this->user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($this->user, WelcomeMail::class);
    }

    public function test_a_code_stops_working_after_five_wrong_guesses(): void
    {
        $code = $this->sendCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('verification.code'), ['code' => $wrong])->assertSessionHasErrors('code');
        }

        $this->post(route('verification.code'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertFalse($this->user->fresh()->hasVerifiedEmail());
    }

    public function test_a_code_expires_and_only_the_newest_one_works(): void
    {
        $first = $this->sendCode();
        $this->travel(2)->minutes();
        $second = $this->sendCode();

        if ($first !== $second) {
            $this->post(route('verification.code'), ['code' => $first])->assertSessionHasErrors('code');
        }

        $this->travel(16)->minutes();
        $this->post(route('verification.code'), ['code' => $second])->assertSessionHasErrors('code');
        $this->assertFalse($this->user->fresh()->hasVerifiedEmail());
    }

    public function test_codes_are_sent_at_most_once_a_minute(): void
    {
        $this->sendCode();
        $this->sendCode();

        Notification::assertSentToTimes($this->user, EmailVerificationCode::class, 1);
        $this->get(route('verification.notice'))->assertInertia(fn ($page) => $page->where('resendIn', fn ($s) => $s > 50));
    }

    public function test_a_mistyped_address_can_be_changed(): void
    {
        $old = $this->sendCode();
        $this->put(route('verification.address'), ['email' => 'right@example.com'])->assertSessionHasNoErrors();
        $new = $this->latestCode();

        if ($old !== $new) {
            $this->post(route('verification.code'), ['code' => $old])->assertSessionHasErrors('code');
        }

        $this->post(route('verification.code'), ['code' => $new])->assertRedirect(route('dashboard'));
        $this->assertSame('right@example.com', $this->user->fresh()->email);

        // Once confirmed, changing it goes through the profile page.
        $this->put(route('verification.address'), ['email' => 'other@example.com'])->assertForbidden();
    }

    public function test_an_address_in_use_is_refused(): void
    {
        $other = User::factory()->create();

        $this->put(route('verification.address'), ['email' => $other->email])->assertSessionHasErrors('email');
    }
}
