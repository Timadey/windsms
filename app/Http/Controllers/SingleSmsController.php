<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Exceptions\InsufficientBalanceException;
use App\Http\Requests\StoreSingleSmsRequest;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Services\SingleSmsService;
use App\Services\Wallet\PricingService;
use App\Services\Wallet\SmsBillingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SingleSmsController extends Controller
{
    public function __construct(
        protected SingleSmsService $singleSmsService
    ) {}

    public function index(Request $request)
    {
        return Inertia::render('SingleSms/Index', [
            'messages' => CampaignLog::where('user_id', $request->user()->id)
                ->whereNull('campaign_id') // Campaigns have their own reports.
                ->with('subscriber:id,name')
                ->latest('id')
                ->paginate(20)
                ->through(fn (CampaignLog $log) => [
                    'id' => $log->id,
                    'name' => $log->subscriber?->name,
                    'phone' => formatPhoneNumber($log->phone_number),
                    'text' => $log->message_sent,
                    'state' => match (true) {
                        $log->delivery_status === DeliveryStatus::Delivered => 'delivered',
                        $log->delivery_status === DeliveryStatus::Checking => 'checking',
                        $log->failureReason() !== null => 'failed',
                        $log->delivery_status === DeliveryStatus::Unconfirmed => 'unconfirmed',
                        default => 'sending',
                    },
                    'reason' => $log->failureReason(),
                    'price_kobo' => $log->price_kobo,
                    'refunded' => $log->billing_status === SmsBillingService::REFUNDED,
                    'at' => ($log->sent_at ?? $log->created_at)->toIso8601String(),
                ]),
        ]);
    }

    public function create(Request $request, PricingService $pricing)
    {
        return Inertia::render('SingleSms/Create', [
            'prices' => $pricing->all(),
            'balanceKobo' => $request->user()->wallet_balance_kobo,
            'senderIds' => $request->user()->senderIds()->whereIn('status', ['approved', 'pending'])->latest('approved_at')
                ->get(['sender_id', 'status', 'corporate_approved_at']),
            'sharedSender' => SenderId::SHARED,
        ]);
    }

    public function store(StoreSingleSmsRequest $request)
    {
        try {
            $result = $this->singleSmsService->sendSingleSms(
                $request->validated(),
                $request->user()
            );

            return redirect()->route('single-sms.index')->with('success', $result['message']);
        } catch (InsufficientBalanceException $e) {
            return back()->withErrors(['balance' => $e->getMessage()]);
        } catch (\Exception $e) {
            logger()->error($e->getMessage());

            return back()->with('error', $e->getMessage());
        }
    }

    public function searchSubscribers(Request $request)
    {
        $subscribers = $this->singleSmsService->searchSubscribers(trim((string) $request->query('query')), $request->user());

        return response()->json($subscribers);
    }
}
