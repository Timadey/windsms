<?php

namespace App\Services\Wallet;

use App\Enums\SmsRoute;
use App\Models\Campaign;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\MessageRenderer;
use Illuminate\Database\Eloquent\Builder;

/**
 * Works out the most a campaign can cost before anything is sent.
 */
class CampaignQuoteService
{
    public function __construct(private PricingService $pricing, private MessageRenderer $renderer) {}

    /**
     * @param  array{route?: string|null, message: string, spintax_message?: string|null, recipient_type: string, tag_ids?: array|null, phone_numbers?: array|null}  $data
     * @return array{recipients: int, pages: int, max_pages_per_message: int, price_per_page_kobo: int, total_kobo: int}
     */
    public function quote(User $user, array $data): array
    {
        $price = $this->pricing->requirePricePerPage(SmsRoute::from($data['route'] ?? SmsRoute::Promotional->value));
        $template = ($data['spintax_message'] ?? null) ?: $data['message'];

        if ($data['recipient_type'] === 'manual') {
            $recipients = count(array_unique($data['phone_numbers'] ?? []));
            $maxPages = $this->renderer->maxPages($template);
            $pages = $recipients * $maxPages;
        } else {
            $query = self::tagged($user->id, $data['tag_ids'] ?? []);
            $recipients = $query->count();

            if ($this->renderer->isPersonalised($template)) {
                [$pages, $maxPages] = [0, 0];

                // A long or accented name can add a page for that person alone.
                foreach ($query->select(['subscribers.id', 'name', 'phone_number', 'metadata'])->lazyById(1000) as $subscriber) {
                    $own = $this->renderer->maxPages($template, $subscriber);
                    $pages += $own;
                    $maxPages = max($maxPages, $own);
                }
            } else {
                $maxPages = $this->renderer->maxPages($template);
                $pages = $recipients * $maxPages;
            }
        }

        return [
            'recipients' => $recipients,
            'pages' => $pages,
            'max_pages_per_message' => $maxPages,
            'price_per_page_kobo' => $price,
            'total_kobo' => $pages * $price,
        ];
    }

    public function quoteCampaign(Campaign $campaign): array
    {
        return $this->quote($campaign->user, [
            ...$campaign->only(['message', 'spintax_message', 'recipient_type', 'tag_ids', 'phone_numbers']),
            'route' => $campaign->route->value,
        ]);
    }

    public static function tagged(int $userId, array $tagIds): Builder
    {
        return Subscriber::where('user_id', $userId)
            ->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $tagIds));
    }
}
