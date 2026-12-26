<?php

namespace App\Notifications;

use App\Models\SenderId;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class SenderIdApproved extends BrandedEmail implements ShouldQueue
{
    public function __construct(public SenderId $senderId) {}

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->senderId->sender_id;

        return self::email('senderid-approved', "{$name} is approved. You can send now", [
            'firstName' => self::firstName($notifiable),
            'senderId' => $name,
            'newCampaignUrl' => route('campaigns.create'),
        ]);
    }
}
