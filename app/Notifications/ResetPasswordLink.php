<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

/** The look of Laravel's own password reset email. */
class ResetPasswordLink extends BrandedEmail
{
    public function __construct(public string $token) {}

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('password-reset', 'Reset your windsms password', [
            'firstName' => self::firstName($notifiable),
            'resetUrl' => route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]),
            'expiresMinutes' => (string) config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
        ]);
    }
}
