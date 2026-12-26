<?php

namespace App\Services;

use App\Models\SenderId;
use App\Models\User;
use App\Notifications\NewSenderIdForReview;
use App\Notifications\SenderIdApproved;
use App\Notifications\SenderIdRejected;
use App\Notifications\SenderIdSubmitted;
use App\Notifications\TeamEmail;
use App\Services\Api\EventRecorder;

class SenderIdService
{
    public function __construct(private EventRecorder $events) {}

    /**
     * Create a sender ID application
     */
    public function createSenderIdApplication(array $data, User $user): SenderId
    {
        $senderId = SenderId::create([
            'user_id' => $user->id,
            'sender_id' => $data['sender_id'],
            'purpose' => $data['purpose'],
            'status' => 'pending',
        ]);

        $user->notify(new SenderIdSubmitted($senderId));
        TeamEmail::toTeam(new NewSenderIdForReview($senderId));

        return $senderId;
    }

    /**
     * Delete a sender ID
     */
    public function deleteSenderId(SenderId $senderId): void
    {
        if ($senderId->status === 'approved') {
            throw new \Exception('Cannot delete approved sender IDs. Please contact support.');
        }

        $senderId->delete();
    }

    /**
     * Approve a sender ID
     */
    public function approveSenderId(SenderId $senderId): SenderId
    {
        if ($holder = $senderId->approvedElsewhere()) {
            throw new \Exception("{$holder->user->email} already sends as {$holder->sender_id}. Reject or delete theirs first if this customer is the rightful owner.");
        }

        $senderId->approve();

        // Not again when the button is pressed twice.
        if ($senderId->wasChanged('status')) {
            $senderId->user->notify(new SenderIdApproved($senderId));
            $this->events->senderId('sender_id.approved', $senderId);
        }

        return $senderId;
    }

    /** Record whether the corporate route's supplier has approved a sender ID. */
    public function setCorporate(SenderId $senderId, bool $approved): void
    {
        $senderId->update(['corporate_approved_at' => $approved ? now() : null]);

        if ($approved) {
            $this->events->senderId('sender_id.approved', $senderId);
        }
    }

    /**
     * Reject a sender ID
     */
    public function rejectSenderId(SenderId $senderId, string $reason): SenderId
    {
        $senderId->reject($reason);

        if ($senderId->wasChanged(['status', 'rejection_reason'])) {
            $senderId->user->notify(new SenderIdRejected($senderId));
            $this->events->senderId('sender_id.rejected', $senderId);
        }

        return $senderId;
    }
}
