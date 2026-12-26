<?php

namespace App\Services;

use App\Models\CampaignLog;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who a campaign goes to.
 */
class AudienceService
{
    /** The saved contacts behind a recipient type; none for typed numbers. */
    public static function contacts(int $userId, string $type, ?array $tagIds): Builder
    {
        $query = Subscriber::where('user_id', $userId);

        return $type === 'all'
            ? $query
            : $query->whereHas('tags', fn ($q) => $q->where('tags.user_id', $userId)->whereIn('tags.id', $tagIds ?? []));
    }

    /** The original messages behind a resend to the numbers it was made for. */
    public static function resent(int $userId, ?int $campaignId, array $numbers): Builder
    {
        return CampaignLog::where('user_id', $userId)->where('campaign_id', $campaignId)->onDoNotDisturb()
            ->whereIn('phone_number', $numbers);
    }

    /**
     * @return array{people: int, repeats: int, nameless: int}
     */
    public function summary(User $user, array $data): array
    {
        $type = $data['recipient_type'] ?? null;

        if ($type === 'manual') {
            $people = count($data['phone_numbers'] ?? []);

            return ['people' => $people, 'repeats' => 0, 'nameless' => $people];
        }

        if ($type === null) {
            return ['people' => 0, 'repeats' => 0, 'nameless' => 0];
        }

        $contacts = self::contacts($user->id, $type, $data['tag_ids'] ?? []);
        $people = $contacts->count();
        $memberships = $type === 'tags'
            ? $user->tags()->whereIn('id', $data['tag_ids'] ?? [])->withCount('subscribers')->get()->sum('subscribers_count')
            : $people;

        return [
            'people' => $people,
            // In more than one of the chosen groups.
            'repeats' => max(0, $memberships - $people),
            'nameless' => (clone $contacts)->where(fn ($q) => $q->whereNull('name')->orWhere('name', ''))->count(),
        ];
    }
}
