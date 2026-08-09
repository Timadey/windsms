<?php

namespace App\Services;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\User;

class CreditChargeService
{
    private ?float $pricePerPart = null;

    private ?float $markupPercent = null;

    /**
     * Warm the pricing settings. Call once before a batch of sends to avoid
     * re-reading settings for every message.
     */
    public function withPrices(): self
    {
        $this->pricePerPart = $this->pricePerPart();
        $this->markupPercent = $this->markupPercent();

        return $this;
    }

    /**
     * Admin-set credit rate for a single message part.
     */
    public function pricePerPart(): float
    {
        return $this->pricePerPart
            ?? (float) AppSettings::get(AppSettingsEnum::SMS_PRICE_PER_PART);
    }

    /**
     * Admin-set markup percentage applied on top of the provider's charge.
     */
    public function markupPercent(): float
    {
        return $this->markupPercent
            ?? (float) AppSettings::get(AppSettingsEnum::CREDIT_MARKUP_PERCENT);
    }

    /**
     * Estimate the credits a message of the given part count would consume.
     * Used only to validate the wallet before sending.
     */
    public function estimateCharge(int $messageParts): float
    {
        return round($messageParts * $this->pricePerPart(), 2);
    }

    /**
     * Compute the actual credits to charge the user for a sent message.
     *
     * Uses the provider-reported charge plus the admin markup. Falls back to
     * the admin per-part rate when the provider does not report a charge.
     *
     * @return array{credits_charged: float, provider_charge: float|null}
     */
    public function computeCharge(?float $providerCharge, int $messageParts): array
    {
        if ($providerCharge !== null && $providerCharge > 0) {
            $creditsCharged = round($providerCharge * (1 + $this->markupPercent() / 100), 2);

            return [
                'credits_charged' => $creditsCharged,
                'provider_charge' => $providerCharge,
            ];
        }

        return [
            'credits_charged' => $this->estimateCharge($messageParts),
            'provider_charge' => null,
        ];
    }

    /**
     * Whether the user has enough credits for a message of the given part count.
     */
    public function canSend(User $user, int $messageParts): bool
    {
        return $user->hasEnoughCredits($this->estimateCharge($messageParts));
    }

    /**
     * Whether the user has enough credits to send to the given recipient count.
     */
    public function canSendTotal(User $user, int $recipientCount, string $message): bool
    {
        return $user->hasEnoughCredits($this->estimateTotal($recipientCount, $message));
    }

    /**
     * Estimate the total credits required to send the message to a recipient count.
     */
    public function estimateTotal(int $recipientCount, string $message): float
    {
        $parts = determineNumberOfSms(1, $message);

        return round($parts * $recipientCount * $this->pricePerPart(), 2);
    }
}
