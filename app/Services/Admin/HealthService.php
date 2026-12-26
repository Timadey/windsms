<?php

namespace App\Services\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\SmsBatchStatus;
use App\Enums\SmsRoute;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\PaymentDispute;
use App\Models\SenderId;
use App\Models\WebhookEndpoint;
use App\Services\Sms\SmsService;
use App\Services\Wallet\PricingService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What needs the team's attention right now. Issues marked "email" are the
 * ones that cannot wait for someone to open the page.
 */
class HealthService
{
    private const NAMES = ['smslive247' => 'SMSLive247', 'kudisms' => 'KudiSMS', 'mtn' => 'MTN', 'fake' => 'The fake supplier'];

    private const STOPPED_AFTER_MINUTES = 15;

    private const STUCK_AFTER_MINUTES = 30;

    public function __construct(private SmsService $sms, private PricingService $pricing) {}

    public static function supplierName(string $provider): string
    {
        return self::NAMES[$provider] ?? $provider;
    }

    /** @return array<int, array{key: string, email: bool, title: string, detail: string, url: string|null}> */
    public function issues(): array
    {
        return collect([
            ...$this->stopped(Signals::WORKER, 'Messages are not being sent', 'The worker that sends campaigns and emails'),
            ...($this->sms->isFake() || ! WebhookEndpoint::exists() ? [] : $this->stopped(Signals::API_WORKER, 'Webhooks are not being sent', 'The worker that tells customers\' servers about their messages')),
            ...$this->stopped(Signals::SCHEDULER, 'Scheduled work has stopped', 'The scheduler that starts campaigns and checks deliveries'),
            ...$this->lowBalances(),
            ...$this->failures(),
            ...$this->stuck(),
            ...$this->disputes(),
            ...$this->senderIds(),
            ...$this->mixer(),
            ...$this->noAddress(),
        ])->sortByDesc('email')->values()->all();
    }

    /** Only whether a process is running, for the other one to check. */
    public function stopped(string $process, string $title, string $what): array
    {
        $last = Signals::lastBeat($process);

        return $last->gt(now()->subMinutes(self::STOPPED_AFTER_MINUTES)) ? [] : [self::issue(
            "stopped:{$process}", $title,
            "{$what} was last seen {$last->format('j M, g:i A')}. Restart it in Coolify.",
        )];
    }

    /** Asks each supplier in use. Slow, so never done while a page loads. */
    public function refreshBalances(): void
    {
        $balances = [];

        foreach ($this->sms->isFake() ? [] : SmsRoute::cases() as $route) {
            if (! $this->pricing->costPerPage($route)) {
                continue; // Nobody can send on this route.
            }

            try {
                $provider = $this->sms->resolveProvider($route)->name();

                if ($provider === 'mtn' || isset($balances[$provider])) {
                    continue; // MTN has no balance to ask for.
                }

                $balance = str_replace(',', '', (string) ($this->sms->getBalance($route)['balance'] ?? ''));
                $balances[$provider] = ['balance' => is_numeric($balance) ? (float) $balance : null, 'at' => now()->getTimestamp()];
            } catch (\InvalidArgumentException) {
                continue; // The settings name a supplier that cannot serve the route.
            }
        }

        Signals::setBalances($balances);
    }

    private function lowBalances(): array
    {
        $issues = [];
        $minimum = AppSettings::get(AppSettingsEnum::LOW_SUPPLIER_BALANCE);

        foreach (Signals::balances() as $provider => ['balance' => $balance]) {
            $name = self::supplierName($provider);

            if ($balance === null) {
                $issues[] = self::issue("balance-unknown:{$provider}", "Could not check the {$name} balance",
                    'Check its API key in Admin Settings. If the key is right, their service may be down.', route('admin.settings.index'), email: false);
            } elseif ($balance <= 0 || $balance < $minimum) {
                $issues[] = self::issue("balance:{$provider}", $balance <= 0 ? "{$name} balance is empty" : "{$name} balance is low",
                    'They show '.number_format($balance, 2).' left. Messages stop when it runs out, so top it up.');
            }
        }

        return $issues;
    }

    /** Suppliers refusing messages, or phones not getting them, over the last hour. */
    private function failures(): array
    {
        $issues = [];
        $usual = $this->undelivered(now()->subDays(7), now()->subHour());

        foreach ($this->undelivered(now()->subHour(), now()) as $provider => $recent) {
            $name = self::supplierName($provider);

            if ($recent['total'] >= 5 && $recent['refused'] / $recent['total'] >= 0.5) {
                $issues[] = $this->refused($provider, $name, $recent);

                continue;
            }

            $rate = $recent['total'] ? $recent['undelivered'] / $recent['total'] : 0;
            $before = $usual[$provider] ?? ['total' => 0, 'undelivered' => 0];
            $limit = $before['total'] >= 100 ? max(0.25, 2 * $before['undelivered'] / $before['total']) : 0.5;

            if ($recent['total'] >= 50 && $rate >= $limit) {
                $issues[] = self::issue("undelivered:{$provider}", 'More messages than usual are not arriving', sprintf(
                    '%s could not deliver %d%% of %s messages in the last hour.%s', $name, round($rate * 100), number_format($recent['total']),
                    $before['total'] >= 100 ? sprintf(' It was %d%% over the week before.', round(100 * $before['undelivered'] / $before['total'])) : '',
                ));
            }
        }

        return $issues;
    }

    private function refused(string $provider, string $name, array $recent): array
    {
        $failed = fn () => $this->messages(now()->subHour(), now())->where('batches.provider', $provider)->where('logs.status', 'failed');
        $reason = $failed()->groupBy('logs.error_message')->orderByRaw('COUNT(*) DESC')->value('logs.error_message') ?: 'No reason given.';
        $customers = $failed()->distinct()->limit(2)->pluck('logs.user_id');
        $label = (new CampaignLog)->forceFill(['status' => 'failed', 'error_message' => $reason])->failureReason();

        return self::issue(
            "refused:{$provider}:{$label}",
            sprintf('%s of %s messages to %s failed in the last hour', number_format($recent['refused']), number_format($recent['total']), $name),
            ($customers->count() === 1 ? 'All from one customer. ' : '').'Main reason: '.mb_strimwidth($reason, 0, 200, '…'),
            $customers->count() === 1 ? route('admin.customers.show', $customers->first()) : null,
        );
    }

    /** @return array<string, array{total: int, refused: int, undelivered: int}> by supplier */
    private function undelivered(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        return $this->messages($from, $to)->groupBy('batches.provider')
            ->selectRaw("batches.provider, COUNT(*) as total, SUM(CASE WHEN logs.status = 'failed' THEN 1 ELSE 0 END) as refused")
            ->selectRaw('SUM(CASE WHEN logs.delivery_status = ? THEN 1 ELSE 0 END) as undelivered', [DeliveryStatus::Undelivered->value])
            ->get()->keyBy('provider')
            ->map(fn ($row) => ['total' => (int) $row->total, 'refused' => (int) $row->refused, 'undelivered' => (int) $row->undelivered])
            ->all();
    }

    private function messages(\DateTimeInterface $from, \DateTimeInterface $to): Builder
    {
        return DB::table('campaign_logs as logs')->join('sms_batches as batches', 'batches.id', '=', 'logs.sms_batch_id')
            ->where('batches.submitted_at', '>=', $from)->where('batches.submitted_at', '<', $to)->where('batches.is_test', false)
            ->when(! $this->sms->isFake(), fn ($query) => $query->where('batches.provider', '!=', 'fake'));
    }

    /** Campaigns that should have moved on by now. */
    private function stuck(): array
    {
        $since = now()->subMinutes(self::STUCK_AFTER_MINUTES);

        $campaigns = Campaign::query()
            ->where(fn ($query) => $query->where('status', 'scheduled')->where('dispatch_at', '<', $since))
            ->orWhere(fn ($query) => $query->where('status', 'processing')->where('updated_at', '<', $since)
                ->where(fn ($query) => $query->whereNull('planned_at')->orWhereHas('smsBatches', fn ($batches) => $batches
                    ->whereIn('status', array_column(SmsBatchStatus::unsettled(), 'value'))
                    ->where('updated_at', '<', $since)
                    // Some wait on purpose before they are tried again.
                    ->where(fn ($query) => $query->whereNull('next_action_at')->orWhere('next_action_at', '<', $since)))));

        $count = $campaigns->count();

        if ($count === 0) {
            return [];
        }

        $first = $campaigns->with('user:id,name')->oldest('id')->first();

        return [self::issue('stuck', $count === 1 ? 'A campaign is stuck' : "{$count} campaigns are stuck",
            "\"{$first->name}\" from {$first->user->name} has not moved for over ".self::STUCK_AFTER_MINUTES.' minutes.',
            route('admin.customers.show', $first->user_id))];
    }

    private function disputes(): array
    {
        $open = PaymentDispute::whereNull('resolved_at');
        $count = $open->count();
        $due = $open->min('due_at');

        // They have an email of their own.
        return $count === 0 ? [] : [self::issue('disputes', $count === 1 ? 'A payment dispute needs a response' : "{$count} payment disputes need a response",
            $due ? 'Respond by '.now()->parse($due)->format('j M, g:i A').'.' : 'Respond in the Paystack dashboard.', route('admin.disputes.index'), email: false)];
    }

    private function senderIds(): array
    {
        $count = SenderId::pending()->count();

        return $count === 0 ? [] : [self::issue('sender-ids', $count === 1 ? 'A sender ID is waiting for approval' : "{$count} sender IDs are waiting for approval",
            'The oldest was requested '.now()->parse(SenderId::pending()->min('created_at'))->diffForHumans().'.', route('admin.sender-ids.index', ['status' => 'pending']), email: false)];
    }

    private function mixer(): array
    {
        $mixer = Signals::mixer();

        return ! $mixer ? [] : [self::issue('mixer', 'The AI mixer is not working',
            ($mixer['failures'] === 1 ? 'The last mix failed: ' : "The last {$mixer['failures']} mixes failed: ").$mixer['error'], route('admin.settings.index'), email: false)];
    }

    private function noAddress(): array
    {
        return config('mail.admin_address') ? [] : [self::issue('no-address', 'Urgent emails are off',
            'Set ADMIN_NOTIFY_EMAIL in the environment to hear about problems when you are not on this page.', email: false)];
    }

    private static function issue(string $key, string $title, string $detail, ?string $url = null, bool $email = true): array
    {
        return compact('key', 'email', 'title', 'detail', 'url');
    }
}
