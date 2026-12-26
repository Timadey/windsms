<?php

namespace App\Services\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\SmsRoute;
use App\Models\CampaignLog;
use App\Models\User;
use App\Models\WalletEntry;
use App\Services\Sms\SmsService;
use App\Services\Wallet\PricingService;
use App\Services\Wallet\SmsBillingService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** The figures on the admin overview. */
class OverviewService
{
    /** Days before today that each period starts. */
    public const PERIODS = ['today' => 0, '7' => 6, '30' => 29];

    private const QUIET_DAYS = 14;

    public function __construct(private SmsService $sms, private PricingService $pricing) {}

    public function figures(string $period): array
    {
        return Cache::remember("admin-overview:{$period}", 60, function () use ($period) {
            $from = today()->subDays(self::PERIODS[$period]);
            $rows = $this->messageRows($from);

            return [
                'money' => $this->money($from, $rows),
                'messages' => $this->messages($rows),
                'routes' => $rows->groupBy(fn ($row) => "{$row->route}|{$row->provider}")->map(fn ($rows) => [
                    'route' => $rows[0]->route,
                    'supplier' => HealthService::supplierName($rows[0]->provider),
                    ...$this->messages($rows),
                ])->sortByDesc('total')->values()->all(),
                'reasons' => $this->reasons($from),
                'customers' => $this->customers($from),
                'biggest' => $this->spenders($from, now())->all(),
                'at' => now()->toIso8601String(),
            ];
        });
    }

    /** Good customers who have stopped, whatever the period. */
    public function quiet(): array
    {
        return Cache::remember('admin-overview:quiet', 3600, fn () => $this->spenders(
            now()->subDays(90), now()->subDays(self::QUIET_DAYS),
            fn (Builder $query) => $query->whereNotExists(fn ($later) => $later->from('sms_batches as later')
                ->whereColumn('later.user_id', 'batches.user_id')->where('later.is_test', false)->where('later.submitted_at', '>=', now()->subDays(self::QUIET_DAYS))),
        )->all());
    }

    /** Batches handed to a supplier. Those from the fake supplier only count while everything is fake. */
    private function batches(Carbon $from): Builder
    {
        return DB::table('sms_batches as batches')->where('batches.submitted_at', '>=', $from)->where('batches.is_test', false)
            ->when(! $this->sms->isFake(), fn ($query) => $query->where('batches.provider', '!=', 'fake'));
    }

    private function messageRows(Carbon $from): Collection
    {
        return DB::table('campaign_logs as logs')
            ->joinSub($this->batches($from)->select('id', 'route', 'provider'), 'batches', 'batches.id', '=', 'logs.sms_batch_id')
            ->groupBy('batches.route', 'batches.provider', 'logs.status', 'logs.delivery_status', 'logs.billing_status')
            ->selectRaw('batches.route, batches.provider, logs.status, logs.delivery_status, logs.billing_status, COUNT(*) as total, SUM(logs.price_kobo) as kobo')
            ->get();
    }

    private function messages(Collection $rows): array
    {
        $sum = fn (callable $test) => (int) $rows->filter($test)->sum('total');
        $figures = [
            'total' => (int) $rows->sum('total'),
            'delivered' => $sum(fn ($row) => $row->delivery_status === DeliveryStatus::Delivered->value),
            'undelivered' => $sum(fn ($row) => $row->delivery_status === DeliveryStatus::Undelivered->value),
            'failed' => $sum(fn ($row) => $row->status === 'failed'),
            'unconfirmed' => $sum(fn ($row) => $row->delivery_status === DeliveryStatus::Unconfirmed->value),
        ];

        return $figures + [
            'waiting' => max(0, $figures['total'] - array_sum(array_diff_key($figures, ['total' => 0]))),
            'refunded_kobo' => (int) $rows->where('billing_status', SmsBillingService::REFUNDED)->sum('kobo'),
        ];
    }

    private function money(Carbon $from, Collection $rows): array
    {
        $topUps = WalletEntry::where('type', WalletEntry::TOP_UP)->where('created_at', '>=', $from);
        $sales = (int) $rows->whereIn('billing_status', [SmsBillingService::HELD, SmsBillingService::CHARGED])->sum('kobo');
        $known = (int) $this->batches($from)->sum('provider_cost_kobo');
        $guessed = $this->guessedCost($from);
        $wallets = DB::table('users')->selectRaw('SUM(wallet_balance_kobo) as available, SUM(wallet_held_kobo) as held')->first();

        return [
            'top_ups_kobo' => (int) (clone $topUps)->sum('amount_kobo'),
            'top_ups' => $topUps->count(),
            'sales_kobo' => $sales,
            'cost_kobo' => $known + $guessed,
            'guessed_cost_kobo' => $guessed,
            'profit_kobo' => $sales - $known - $guessed,
            'wallets_kobo' => (int) $wallets->available + (int) $wallets->held,
            'held_kobo' => (int) $wallets->held,
        ];
    }

    /** For messages whose supplier has not said what it charged, the cost an admin entered. */
    private function guessedCost(Carbon $from): int
    {
        return (int) DB::table('campaign_logs as logs')
            ->joinSub($this->batches($from)->whereNull('provider_cost_kobo')->select('id', 'route'), 'batches', 'batches.id', '=', 'logs.sms_batch_id')
            ->where('logs.status', 'sent')
            ->groupBy('batches.route')
            ->selectRaw('batches.route, SUM(logs.message_parts) as pages')
            ->get()
            ->sum(fn ($row) => $row->pages * $this->pricing->costPerPage(SmsRoute::from($row->route)));
    }

    private function reasons(Carbon $from): array
    {
        return DB::table('campaign_logs as logs')
            ->joinSub($this->batches($from)->select('id'), 'batches', 'batches.id', '=', 'logs.sms_batch_id')
            ->where(fn ($query) => $query->where('logs.status', 'failed')->orWhere('logs.delivery_status', DeliveryStatus::Undelivered->value))
            ->groupBy('logs.status', 'logs.delivery_status', 'logs.provider_status', 'logs.error_message')
            ->selectRaw('logs.status, logs.delivery_status, logs.provider_status, logs.error_message, COUNT(*) as total')
            ->orderByDesc('total')->limit(200)->get()
            ->groupBy(fn ($row) => (new CampaignLog)->forceFill(collect($row)->except('total')->all())->failureReason())
            ->map(fn ($rows, $reason) => ['reason' => $reason, 'total' => (int) $rows->sum('total')])
            ->sortByDesc('total')->take(5)->values()->all();
    }

    private function customers(Carbon $from): array
    {
        $new = fn () => User::where('is_admin', false)->where('created_at', '>=', $from);

        return [
            'new' => $new()->count(),
            'topped_up' => $new()->whereHas('walletEntries', fn ($query) => $query->where('type', WalletEntry::TOP_UP))->count(),
            'sent' => $new()->whereExists(fn ($query) => $query->from('sms_batches')->whereColumn('sms_batches.user_id', 'users.id')->where('is_test', false)->whereNotNull('submitted_at'))->count(),
            'active' => $this->batches($from)->distinct()->count('user_id'),
        ];
    }

    private function spenders(Carbon $from, Carbon $to, ?callable $only = null): Collection
    {
        return $this->batches($from)->where('batches.submitted_at', '<', $to)
            ->join('campaign_logs as logs', 'logs.sms_batch_id', '=', 'batches.id')
            ->join('users', 'users.id', '=', 'batches.user_id')
            ->whereIn('logs.billing_status', [SmsBillingService::HELD, SmsBillingService::CHARGED])
            ->when($only, $only)
            ->groupBy('users.id', 'users.name')
            ->selectRaw('users.id, users.name, COUNT(*) as messages, SUM(logs.price_kobo) as spent, MAX(batches.submitted_at) as last_at')
            ->orderByDesc('spent')->limit(5)->get()
            ->map(fn ($row) => [
                'id' => $row->id, 'name' => $row->name, 'messages' => (int) $row->messages, 'spent_kobo' => (int) $row->spent,
                'last_at' => Carbon::parse($row->last_at)->toIso8601String(),
            ]);
    }
}
