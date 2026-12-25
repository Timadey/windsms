<?php

namespace App\Services;

use App\Models\CampaignLog;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Sms\SmsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SingleSmsService
{
    public function __construct(
        private SmsService $smsService,
        private CreditChargeService $chargeService
    ) {}

    /**
     * Send a single SMS.
     *
     * The wallet is validated against an estimate before sending; the actual
     * charge (provider charge + markup) is deducted only after a successful
     * send.
     */
    public function sendSingleSms(array $data, User $user): array
    {
        $senderId = $data['sender_id'] ?? 'Windnotes';
        $message = $data['message'];

        $this->chargeService->withPrices();

        // Estimate parts from message length and validate the wallet
        $messageParts = determineNumberOfSms(1, $message);

        if (! $this->chargeService->canSend($user, $messageParts)) {
            throw new \Exception('Insufficient credits. Please top up your credit balance.');
        }

        // Resolve phone number and subscriber
        $phoneNumber = null;
        $subscriberId = null;

        if ($data['recipient_type'] === 'subscriber') {
            $subscriber = Subscriber::where('user_id', $user->id)->find($data['subscriber_id']);

            if (! $subscriber) {
                throw new \Exception('Subscriber not found.');
            }

            $phoneNumber = $subscriber->phone_number;
            $subscriberId = $subscriber->id;
        } else {
            $phoneNumber = formatPhoneNumber($data['phone_number']);
        }

        // Send SMS
        $result = $this->smsService->composeSms($phoneNumber, $message, $senderId);

        if ($result->success) {
            $charge = $this->chargeService->computeCharge($result->creditsCharged, $messageParts);

            // Lock the user row so the recorded before/after balances are
            // consistent with the debit, all in a single transaction.
            DB::transaction(function () use ($user, $subscriberId, $phoneNumber, $message, $charge, $messageParts) {
                $lockedUser = User::query()->lockForUpdate()->find($user->id);
                $balanceBefore = (float) $lockedUser->credit_balance;
                $balanceAfter = round($balanceBefore - $charge['credits_charged'], 2);

                CampaignLog::create([
                    'user_id' => $user->id,
                    'campaign_id' => null,
                    'subscriber_id' => $subscriberId,
                    'phone_number' => $phoneNumber,
                    'message_sent' => $message,
                    'provider_charge' => $charge['provider_charge'],
                    'credits_charged' => $charge['credits_charged'],
                    'message_parts' => $messageParts,
                    'credit_balance_before' => $balanceBefore,
                    'credit_balance_after' => $balanceAfter,
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                $lockedUser->decrement('credit_balance', $charge['credits_charged']);
            });

            return ['success' => true, 'message' => 'SMS sent successfully.'];
        }

        logger()->error('Failed to send SMS', ['error' => $result->error]);

        throw new \Exception('Failed to send SMS, please try again later');
    }

    /**
     * Search subscribers
     */
    public function searchSubscribers(string $query, User $user): Collection
    {
        return Subscriber::where('user_id', $user->id)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('phone_number', 'like', "%{$query}%");
            })
            ->limit(20)
            ->get(['id', 'name', 'phone_number']);
    }
}
