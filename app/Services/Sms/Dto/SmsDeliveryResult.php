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
        // The provider definitely did not take the message, but may do so later.
        public readonly bool $retryable = false,
        // We cannot tell whether the provider took it, so it must not be resent.
        public readonly bool $uncertain = false,
        public readonly ?string $provider = null,
        /** @var array<string, string> phone number => provider message ID */
        public readonly array $messageIds = [],
    ) {}

    /**
     * Build a result from a provider's raw response payload.
     */
    public static function fromArray(array $data, bool $success, ?string $error = null, ?string $provider = null, array $messageIds = []): self
    {
        return new self(
            success: $success,
            batchId: self::value($data, ['batchID', 'batchId', 'batch_id']),
            senderId: self::value($data, ['senderID', 'senderId', 'sender_id']),
            messageText: self::value($data, ['messageText', 'message', 'message_text']),
            messageParts: self::int($data, ['messageParts', 'message_parts']),
            totalProcessed: self::int($data, ['totalProcessed', 'total_processed']),
            totalFailed: self::int($data, ['totalFailed', 'total_failed']),
            creditsCharged: self::float($data, ['walletCharge', 'creditsCharged', 'credits_charged', 'cost']),
            creditBalance: self::float($data, ['walletBalance', 'creditBalance', 'credit_balance', 'balance']),
            status: self::value($data, ['status']),
            error: $error,
            provider: $provider,
            messageIds: $messageIds,
        );
    }

    /** The supplier's charge, which both launch suppliers report in Naira. */
    public function costKobo(): ?int
    {
        return $this->creditsCharged > 0 ? (int) round($this->creditsCharged * 100) : null;
    }

    public static function failure(string $error, bool $retryable = false, bool $uncertain = false): self
    {
        return new self(success: false, error: $error, retryable: $retryable, uncertain: $uncertain);
    }

    /**
     * Classify an HTTP error response from a provider.
     */
    public static function httpFailure(int $status, string $error): self
    {
        return self::failure(
            $error,
            // Bad key, empty supplier wallet, throttled: refused, worth retrying.
            retryable: in_array($status, [401, 402, 403, 429], true),
            // The server may have accepted the message before it broke.
            uncertain: $status >= 500 || $status === 408,
        );
    }

    /**
     * Classify a request that got no response.
     */
    public static function connectionFailure(string $error): self
    {
        $neverSent = (bool) preg_match('/could not resolve|connection refused|failed to connect|couldn.t connect|curl error (6|7)\b/i', $error);

        return self::failure($error, retryable: $neverSent, uncertain: ! $neverSent);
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
            // Some providers format amounts with thousands separators.
            $value = is_string($data[$key] ?? null) ? str_replace(',', '', $data[$key]) : ($data[$key] ?? null);

            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }
}
