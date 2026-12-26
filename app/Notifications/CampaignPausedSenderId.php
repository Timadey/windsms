<?php

namespace App\Notifications;

use App\Enums\SmsRoute;
use App\Models\Campaign;
use App\Models\SenderId;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/** The sender ID lost its approval while the campaign waited for its time. */
class CampaignPausedSenderId extends BrandedEmail implements ShouldQueue
{
    public function __construct(public Campaign $campaign) {}

    /** It may have been approved again in the meantime. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $campaign = $this->campaign->fresh();

        return $campaign?->status === 'paused' && ! SenderId::allows($campaign->user_id, $campaign->sender_id, $campaign->route);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('campaign-paused-senderid', "{$this->campaign->name} is paused: check your sender ID", [
            'firstName' => self::firstName($notifiable),
            'campaignName' => $this->campaign->name,
            'senderId' => $this->campaign->sender_id ?? SenderId::shared() ?? 'Shared sender ID',
            'route' => $this->campaign->route === SmsRoute::Corporate ? 'Corporate' : 'Promo',
            'senderIdsUrl' => route('sender-ids.index'),
        ]);
    }
}
