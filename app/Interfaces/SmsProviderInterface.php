<?php

namespace App\Interfaces;

use App\Enums\SmsRoute;
use App\Services\Sms\Dto\SmsDeliveryResult;

/**
 * What every SMS platform must implement to be plugged in.
 *
 * Platforms that can be asked about a batch afterwards also implement
 * TracksSmsBatches. Those that push updates instead need a webhook that feeds
 * DeliveryTracker.
 */
interface SmsProviderInterface
{
    /** Stable key stored against each batch, e.g. "smslive247". */
    public function name(): string;

    /** @return array<int, SmsRoute> */
    public function routes(): array;

    /** Most recipients accepted in one request on the given route. */
    public function maxBatchSize(SmsRoute $route): int;

    /** Whether delivery updates arrive by webhook. */
    public function pushesReports(): bool;

    /**
     * Send one text to one or more recipients.
     */
    public function send(array|string $phoneNumbers, string $message, string $senderId, SmsRoute $route = SmsRoute::Promotional): SmsDeliveryResult;

    /**
     * Get SMS balance.
     */
    public function getBalance(): array;
}
