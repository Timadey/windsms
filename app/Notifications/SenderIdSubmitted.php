<?php

namespace App\Notifications;

use App\Models\SenderId;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class SenderIdSubmitted extends BrandedEmail implements ShouldQueue
{
    public function __construct(public SenderId $senderId) {}

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->senderId->sender_id;

        return self::email('senderid-received', "We've got your sender ID request: {$name}", [
            'firstName' => self::firstName($notifiable),
            'senderId' => $name,
            'contactsUrl' => route('subscribers.index'),
        ]);
    }
}
