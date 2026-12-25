<?php

namespace App\Services\Sms\Dto;

/**
 * Deterministic SMS delivery result that all providers must return.
 *
 * Normalizes provider-specific responses into a single contract so the rest
 * of the application can rely on fields like creditsCharged and messageParts
 * regardless of the underlying provider.
 */
class SmsDeliveryResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $batchId = null,
        public readonly ?string $senderId = null,
        public readonly ?string $messageText = null,
        public readonly ?int $messageParts = null,
        public readonly ?int $totalProcessed = null,
        public readonly ?int $totalFailed = null,
        public readonly ?float $creditsCharged = null,
        public readonly ?float $creditBalance = null,
        public readonly ?string $status = null,
        public readonly ?string $error = null,
    ) {}

    /**
     * Build a result from a provider's raw response payload.
     */
    public static function fromArray(array $data, bool $success, ?string $error = null): self
    {
        return new self(
            success: $success,
            batchId: self::value($data, ['batchID', 'batchId', 'batch_id']),
            senderId: self::value($data, ['senderID', 'senderId', 'sender_id']),
            messageText: self::value($data, ['messageText', 'message', 'message_text']),
            messageParts: self::int($data, ['messageParts', 'message_parts']),
            totalProcessed: self::int($data, ['totalProcessed', 'total_processed']),
            totalFailed: self::int($data, ['totalFailed', 'total_failed']),
            creditsCharged: self::float($data, ['creditsCharged', 'credits_charged']),
            creditBalance: self::float($data, ['creditBalance', 'credit_balance', 'balance']),
            status: self::value($data, ['status']),
            error: $error,
        );
    }

    public static function failure(string $error): self
    {
        return new self(success: false, error: $error);
    }

    private static function value(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && $data[$key] !== null && $data[$key] !== '') {
                return (string) $data[$key];
            }
        }

        return null;
    }

    private static function int(array $data, array $keys): ?int
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_numeric($data[$key])) {
                return (int) $data[$key];
            }
        }

        return null;
    }

    private static function float(array $data, array $keys): ?float
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_numeric($data[$key])) {
                return (float) $data[$key];
            }
        }

        return null;
    }
}
