<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\User;
use App\Models\WalletEntry;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * @return array{sent: int, delivered_percent: int|null}
     */
    public function thisMonth(User $user): array
    {
        $counts = CampaignLog::where('user_id', $user->id)
            ->where('status', 'sent')
            ->where('sent_at', '>=', now()->startOfMonth())
            ->toBase()
            ->selectRaw('COUNT(*) as sent, SUM(CASE WHEN delivery_status = ? THEN 1 ELSE 0 END) as delivered', [DeliveryStatus::Delivered->value])
            ->first();

        return [
            'sent' => (int) $counts->sent,
            'delivered_percent' => $counts->sent > 0 ? (int) round($counts->delivered / $counts->sent * 100) : null,
        ];
    }

    /**
     * The steps a new user takes before their first campaign.
     *
     * @return array{wallet: bool, contacts: bool, sender_id: string|null}
     */
    public function setup(User $user): array
    {
        $senderIds = $user->senderIds()->whereIn('status', ['approved', 'pending'])->pluck('status');

        return [
            'wallet' => $user->wallet_balance_kobo > 0
                || $user->walletEntries()->whereIn('type', [WalletEntry::TOP_UP, WalletEntry::ADJUSTMENT])->exists(),
            'contacts' => $user->subscribers()->exists(),
            'sender_id' => $senderIds->contains('approved') ? 'approved' : $senderIds->first(),
        ];
    }

    public function recentCampaigns(User $user, int $limit = 3): Collection
    {
        return $user->campaigns()->withTracking()->latest('id')->take($limit)->get()
            ->map(fn (Campaign $campaign) => $campaign->toRow());
    }
}
