<?php

namespace App\Notifications;

use App\Models\SenderId;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class SenderIdRejected extends BrandedEmail implements ShouldQueue
{
    public function __construct(public SenderId $senderId) {}

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->senderId->sender_id;

        return self::email('senderid-rejected', "{$name} wasn't approved", [
            'firstName' => self::firstName($notifiable),
            'senderId' => $name,
            'reason' => $this->senderId->rejection_reason,
            'senderIdCreateUrl' => route('sender-ids.create'),
        ]);
    }
}
