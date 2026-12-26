<?php

namespace App\Services;

use App\Enums\SmsBatchStatus;
use App\Enums\SmsRoute;
use App\Jobs\SubmitSmsBatch;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Sms\SmsService;
use App\Services\Wallet\PricingService;
use App\Services\Wallet\SmsBillingService;
use App\Services\Wallet\WalletService;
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
        $route = SmsRoute::from($data['route'] ?? SmsRoute::Promotional->value);
        $message = $data['message'];
        $pages = (int) determineNumberOfSms(1, $message);
        $pricePerPage = $this->pricing->requirePricePerPage($route);
        [$phoneNumber, $subscriberId] = $this->recipient($data, $user);
        $provider = $this->smsService->resolveProvider($route)->name();
        $senderId = $data['sender_id'] ?? SenderId::shared() ?? throw new \Exception('You need your own sender ID to send this.');

        $batch = DB::transaction(function () use ($user, $route, $provider, $message, $pages, $pricePerPage, $phoneNumber, $subscriberId, $senderId) {
            $this->wallet->hold($user->id, $pages * $pricePerPage, $this->billing->describe("SMS to {$phoneNumber}", 1, $pages, $pricePerPage), messages: 1);
            // After the hold, which makes messages sent at the same moment wait for each other.
            $this->refuseTooMany($user, $phoneNumber);

            $batch = SmsBatch::create([
                'user_id' => $user->id,
                'route' => $route,
                'provider' => $provider,
                'sender_id' => $senderId,
                'message' => $message,
                'message_parts' => $pages,
                'recipient_count' => 1,
                'status' => SmsBatchStatus::Queued,
            ]);

            $batch->logs()->create([
                'user_id' => $user->id,
                'subscriber_id' => $subscriberId,
                'phone_number' => $phoneNumber,
                'message_sent' => $message,
                'message_parts' => $pages,
                'price_kobo' => $pages * $pricePerPage,
                'billing_status' => SmsBillingService::HELD,
                'status' => 'pending',
            ]);

            return $batch;
        });

        SubmitSmsBatch::dispatchSync($batch);

        return match ($batch->refresh()->status) {
            SmsBatchStatus::Submitted, SmsBatchStatus::Completed => ['success' => true, 'message' => 'SMS sent successfully.'],
            SmsBatchStatus::Failed => throw new \Exception('The SMS could not be sent and you were refunded. Please try again later.'),
            default => throw new \Exception('The supplier has not confirmed this SMS yet, so it may still arrive. We are checking, and will refund you if it was not sent. Please do not send it again yet.'),
        };
    }

    /** Nobody should be flooded by one customer, even one who pays for it. */
    private function refuseTooMany(User $user, string $phoneNumber): void
    {
        $limit = config('sms.single_sms_per_number_daily');
        $number = formatPhoneNumber($phoneNumber, false);

        $today = CampaignLog::where('user_id', $user->id)
            ->whereNull('campaign_id')
            ->where('created_at', '>=', today())
            ->where('status', '!=', 'failed') // Never left us.
            // The same person can be saved as 0801... and 234801...
            ->whereIn('phone_number', [$phoneNumber, formatPhoneNumber($phoneNumber), $number, "+{$number}"])
            ->count();

        if ($today >= $limit) {
            throw new \Exception("You have already sent {$limit} single messages to this number today. You can send it more tomorrow.");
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
