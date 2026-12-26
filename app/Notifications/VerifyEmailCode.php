<?php

namespace App\Notifications;

use App\Services\EmailCodeService;
use Illuminate\Notifications\Messages\MailMessage;

/** Not queued: someone is looking at the screen, waiting for it. */
class VerifyEmailCode extends BrandedEmail
{
    public function __construct(public string $code) {}

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('verify-code', "{$this->code} is your windsms code", [
            'firstName' => self::firstName($notifiable),
            'code' => $this->code,
            'expiresMinutes' => (string) EmailCodeService::MINUTES,
        ]);
    }
}
