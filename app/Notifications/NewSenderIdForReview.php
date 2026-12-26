<?php

namespace App\Notifications;

use App\Models\SenderId;
use Illuminate\Notifications\Messages\MailMessage;

class NewSenderIdForReview extends TeamEmail
{
    public function __construct(public SenderId $senderId) {}

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('admin-senderid-review', "Sender ID to review: {$this->senderId->sender_id}", [
            'senderId' => $this->senderId->sender_id,
            'customerName' => $this->senderId->user->name,
            'customerEmail' => $this->senderId->user->email,
            'submittedAt' => self::when($this->senderId->created_at),
            'pendingCount' => number_format(SenderId::pending()->count()),
            'purpose' => $this->senderId->purpose,
            'adminUrl' => route('admin.sender-ids.index', ['status' => 'pending']),
        ]);
    }
}
