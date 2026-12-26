<?php

namespace App\Services\Wallet;

use App\Enums\SmsRoute;
use App\Models\Campaign;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\AudienceService;
use App\Services\MessageRenderer;

/**
 * Works out the most a campaign can cost before anything is sent.
 */
class CampaignQuoteService
{
    public function __construct(private PricingService $pricing, private MessageRenderer $renderer) {}

    /**
     * @param  array{route?: string|null, message: string, versions?: string[]|null, spintax_message?: string|null, recipient_type: string, tag_ids?: array|null, phone_numbers?: array|null}  $data
     * @return array{recipients: int, pages: int, max_pages_per_message: int, price_per_page_kobo: int, total_kobo: int}
     */
    public function quote(User $user, array $data): array
    {
        $price = $this->pricing->requirePricePerPage(SmsRoute::from($data['route'] ?? SmsRoute::Promotional->value));
        // Anyone may get any version, so each person is priced at their longest.
        $templates = ($data['versions'] ?? null) ?: [($data['spintax_message'] ?? null) ?: $data['message']];
        $worst = fn (?Subscriber $subscriber = null) => max(array_map(fn ($t) => $this->renderer->maxPages($t, $subscriber), $templates));

        if ($data['recipient_type'] === 'resend') {
            $logs = AudienceService::resent($user->id, $data['resend_of_id'], $data['phone_numbers'] ?? []);
            [$recipients, $pages, $maxPages] = [$logs->count(), (int) $logs->sum('message_parts'), (int) $logs->max('message_parts')];
        } elseif ($data['recipient_type'] === 'manual') {
            $recipients = count(array_unique($data['phone_numbers'] ?? []));
            $maxPages = $worst();
            $pages = $recipients * $maxPages;
        } else {
            $query = AudienceService::contacts($user->id, $data['recipient_type'], $data['tag_ids'] ?? []);
            $recipients = $query->count();

            if ($this->renderer->isPersonalised(implode(' ', $templates))) {
                [$pages, $maxPages] = [0, 0];

                // A long or accented name can add a page for that person alone.
                foreach ($query->select(['subscribers.id', 'name', 'phone_number', 'metadata'])->lazyById(1000) as $subscriber) {
                    $own = $worst($subscriber);
                    $pages += $own;
                    $maxPages = max($maxPages, $own);
                }
            } else {
                $maxPages = $worst();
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
            ...$campaign->only(['message', 'versions', 'spintax_message', 'recipient_type', 'tag_ids', 'phone_numbers', 'resend_of_id']),
            'route' => $campaign->route->value,
        ]);
    }
}
