<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;

/** Goes to the old address, whose owner may know nothing about it. */
class EmailAddressChanged extends BrandedEmail implements ShouldQueue
{
    public Carbon $changedAt;

    public function __construct(public User $user, public string $oldEmail, public string $newEmail)
    {
        $this->changedAt = now();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('email-changed', 'Your windsms email address was changed', [
            'firstName' => self::firstName($this->user),
            'oldEmail' => $this->oldEmail,
            'newEmail' => $this->newEmail,
            'changedAt' => self::when($this->changedAt),
        ]);
    }
}
