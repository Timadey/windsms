<?php

namespace App\Services\Sms\Providers;

use App\Enums\DeliveryStatus;
use App\Enums\SmsRoute;
use App\Interfaces\SmsProviderInterface;
use App\Interfaces\TracksSmsBatches;
use App\Models\SmsBatch;
use App\Services\Sms\Dto\RecipientReport;
use App\Services\Sms\Dto\SmsDeliveryResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Behaves like a real supplier without sending anything or using the network.
 *
 * Deliveries arrive gradually: about half after 10 seconds, the rest after 40.
 * Numbers ending in 99 are always undelivered, so failures can be seen too.
 */
class FakeSmsProvider implements SmsProviderInterface, TracksSmsBatches
{
    private const COST_PER_PART = ['promotional' => 3.0, 'corporate' => 3.5];

    public function name(): string
    {
        return 'fake';
    }

    public function routes(): array
    {
        return SmsRoute::cases();
    }

    public function maxBatchSize(SmsRoute $route): int
    {
        // Match the launch suppliers so local runs have realistic batches.
        return $route === SmsRoute::Corporate ? 1 : max(1, (int) config('sms.smslive247_batch_size'));
    }

    public function pushesReports(): bool
    {
        return false;
    }

    public function send(array|string $phoneNumbers, string $message, string $senderId, SmsRoute $route = SmsRoute::Promotional): SmsDeliveryResult
    {
        $numbers = array_values(is_array($phoneNumbers) ? $phoneNumbers : explode(',', $phoneNumbers));
        $parts = (int) determineNumberOfSms(1, $message);
        $id = 'FAKE-'.Str::upper(Str::random(12));
        $charge = round(count($numbers) * $parts * self::COST_PER_PART[$route->value], 2);

        Cache::put("fake_sms:{$id}", ['numbers' => $numbers, 'sent_at' => now()->timestamp, 'charge' => $charge], now()->addDays(4));

        Log::info('🧪 Fake SMS batch accepted; nothing was sent', [
            'batch_id' => $id, 'route' => $route->value, 'recipients' => count($numbers),
        ]);

        return new SmsDeliveryResult(
            success: true,
            batchId: $id,
            messageParts: $parts,
            totalProcessed: count($numbers),
            creditsCharged: $charge,
            provider: $this->name(),
        );
    }

    public function reports(string $providerBatchId): array
    {
        $batch = Cache::get("fake_sms:{$providerBatchId}");
        $age = $batch ? now()->timestamp - $batch['sent_at'] : 0;

        return array_map(function (string $number, int $index) use ($age) {
            $final = $age >= 40 || ($age >= 10 && $index % 2 === 0);

            $status = match (true) {
                ! $final => null,
                str_ends_with($number, '99') => DeliveryStatus::Undelivered,
                default => DeliveryStatus::Delivered,
            };

            return new RecipientReport($number, $status, $status ? strtoupper($status->value) : 'PENDING');
        }, $batch['numbers'] ?? [], array_keys($batch['numbers'] ?? []));
    }

    public function batchCharge(string $providerBatchId): ?float
    {
        return Cache::get("fake_sms:{$providerBatchId}")['charge'] ?? null;
    }

    public function findBatch(SmsBatch $batch): ?string
    {
        return null;
    }

    public function getBalance(): array
    {
        return ['success' => true, 'balance' => null, 'data' => ['fake' => true]];
    }
}
