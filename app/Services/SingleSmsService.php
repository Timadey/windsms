<?php

namespace App\Services;

use App\Enums\SmsBatchStatus;
use App\Enums\SmsRoute;
use App\Exceptions\RefusedException;
use App\Jobs\SubmitSmsBatch;
use App\Models\ApiKey;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Sms\Dto\OutgoingSms;
use App\Services\Sms\Providers\FakeSmsProvider;
use App\Services\Sms\SmsService;
use App\Services\Sms\SmsText;
use App\Services\Wallet\PricingService;
use App\Services\Wallet\SmsBillingService;
use App\Services\Wallet\WalletService;
use App\Support\Api\PublicId;
use App\Support\Search;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SingleSmsService
{
    public function __construct(
        private SmsService $smsService,
        private PricingService $pricing,
        private WalletService $wallet,
        private SmsBillingService $billing,
    ) {}

    /**
     * Send a single SMS straight away.
     *
     * It goes out as a batch of one, so it is held, sent once, tracked and
     * charged or refunded exactly like a campaign message.
     */
    public function sendSingleSms(array $data, User $user): array
    {
        [$phoneNumber, $subscriberId] = $this->recipient($data, $user);

        [$batch] = $this->prepare(new OutgoingSms(
            user: $user,
            route: SmsRoute::from($data['route'] ?? SmsRoute::Promotional->value),
            text: $data['message'],
            numbers: [$phoneNumber],
            senderId: $data['sender_id'] ?? SenderId::shared() ?? throw new \Exception('You need your own sender ID to send this.'),
            subscriberId: $subscriberId,
        ));

        SubmitSmsBatch::dispatchSync($batch);

        return match ($batch->refresh()->status) {
            SmsBatchStatus::Submitted, SmsBatchStatus::Completed => ['success' => true, 'message' => 'SMS sent successfully.'],
            SmsBatchStatus::Failed => throw new \Exception('The SMS could not be sent and you were refunded. Please try again later.'),
            default => throw new \Exception('The supplier has not confirmed this SMS yet, so it may still arrive. We are checking, and will refund you if it was not sent. Please do not send it again yet.'),
        };
    }

    /**
     * Hold the cost and write the messages down, ready to be submitted. All of
     * it happens or none of it does.
     *
     * @return SmsBatch[] one for each request the supplier needs
     */
    public function prepare(OutgoingSms $sms): array
    {
        $pages = SmsText::pages($sms->text);
        $pricePerPage = $this->pricing->requirePricePerPage($sms->route);
        $provider = $sms->isTest() ? new FakeSmsProvider : $this->smsService->resolveProvider($sms->route);
        $count = count($sms->numbers);
        $name = $count === 1 ? "SMS to {$sms->numbers[0]}" : 'SMS through the API';

        return DB::transaction(function () use ($sms, $pages, $pricePerPage, $provider, $count, $name) {
            if (! $sms->isTest()) {
                $this->wallet->hold($sms->user->id, $count * $pages * $pricePerPage, $this->billing->describe($name, $count, $pages, $pricePerPage), messages: $count);
                // After the hold, which makes messages sent at the same moment wait for each other.
                $this->refuseTooMany($sms->user, $sms->numbers);
                $this->refuseNewAccount($sms);
            }

            $batches = [];

            foreach (array_chunk($sms->numbers, $provider->maxBatchSize($sms->route)) as $numbers) {
                $batches[] = $batch = SmsBatch::create([
                    'user_id' => $sms->user->id,
                    'route' => $sms->route,
                    'provider' => $provider->name(),
                    'sender_id' => $sms->senderId,
                    'message' => $sms->text,
                    'message_parts' => $pages,
                    'recipient_count' => count($numbers),
                    'status' => SmsBatchStatus::Queued,
                    'next_action_at' => $sms->notBefore,
                    'source' => $sms->apiKey ? SmsBatch::FROM_API : 'dashboard',
                    'send_id' => $sms->sendId,
                    'api_key_id' => $sms->apiKey?->id,
                    'is_test' => $sms->isTest(),
                ]);

                foreach (array_chunk($numbers, 250) as $some) {
                    CampaignLog::insert(array_map(fn (string $number) => [
                        'user_id' => $sms->user->id,
                        'sms_batch_id' => $batch->id,
                        'subscriber_id' => $sms->subscriberId,
                        'phone_number' => $number,
                        'message_sent' => $sms->text,
                        'message_parts' => $pages,
                        'price_kobo' => $pages * $pricePerPage,
                        'billing_status' => $sms->isTest() ? SmsBillingService::NONE : SmsBillingService::HELD,
                        'status' => 'pending',
                        'public_id' => $sms->apiKey ? PublicId::make('msg') : null,
                        'reference' => $sms->reference,
                        'is_test' => $sms->isTest(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ], $some));
                }
            }

            return $batches;
        });
    }

    /**
     * Nobody should be flooded by one customer, even one who pays for it.
     *
     * @param  string[]  $numbers
     */
    private function refuseTooMany(User $user, array $numbers): void
    {
        $limit = config('sms.single_sms_per_number_daily');

        foreach (array_chunk($numbers, 250) as $some) {
            $today = CampaignLog::where('user_id', $user->id)
                ->whereNull('campaign_id')
                ->where('created_at', '>=', today())
                ->where('status', '!=', 'failed') // Never left us.
                // The same person can be saved as 0801... and 234801...
                ->whereIn('phone_number', array_merge(...array_map(function (string $number) {
                    $full = formatPhoneNumber($number, false);

                    return [$number, formatPhoneNumber($number), $full, "+{$full}"];
                }, $some)))
                ->groupBy('phone_number')->toBase()
                ->selectRaw('phone_number, COUNT(*) as total')
                ->pluck('total', 'phone_number')
                ->mapToGroups(fn ($total, $number) => [formatPhoneNumber((string) $number, false) => (int) $total])
                ->map->sum();

            foreach ($some as $number) {
                if (($today[formatPhoneNumber($number, false)] ?? 0) >= $limit) {
                    throw new RefusedException('daily_number_limit', count($numbers) === 1
                        ? "You have already sent {$limit} single messages to this number today. You can send it more tomorrow."
                        : "You have already sent {$limit} single messages to {$number} today. Leave it out, or send it more tomorrow.", 'to');
                }
            }
        }
    }

    /** Stolen accounts and cards are used fast, so a new API customer starts small. */
    private function refuseNewAccount(OutgoingSms $sms): void
    {
        if (! $sms->apiKey || $sms->user->api_limit_lifted_at) {
            return;
        }

        ['messages_daily' => $limit, 'days' => $days] = config('api.new_account');
        $since = $sms->user->apiKeys()->where('mode', ApiKey::LIVE)->min('created_at');

        if ($since && now()->parse($since)->lt(now()->subDays($days))) {
            return;
        }

        $today = CampaignLog::where('user_id', $sms->user->id)->whereNotNull('public_id')
            ->where('created_at', '>=', today())->where('status', '!=', 'failed')->count();

        if ($today + count($sms->numbers) > $limit) {
            throw new RefusedException('daily_account_limit', sprintf(
                'New accounts can send %s API messages a day in the first %d days, and you have sent %s today. Contact support to have this lifted.',
                number_format($limit), $days, number_format($today),
            ));
        }
    }

    /**
     * @return array{0: string, 1: int|null}
     */
    private function recipient(array $data, User $user): array
    {
        if ($data['recipient_type'] !== 'subscriber') {
            return [formatPhoneNumber($data['phone_number']), null];
        }

        $subscriber = Subscriber::where('user_id', $user->id)->find($data['subscriber_id'])
            ?? throw new \Exception('Subscriber not found.');

        return [$subscriber->phone_number, $subscriber->id];
    }

    /**
     * Search subscribers
     */
    public function searchSubscribers(string $query, User $user): Collection
    {
        return Subscriber::where('user_id', $user->id)
            ->where(function ($q) use ($query) {
                Search::contains($q, 'name', $query);
                Search::contains($q, 'phone_number', $query, 'or');
            })
            ->limit(20)
            ->get(['id', 'name', 'phone_number']);
    }
}
