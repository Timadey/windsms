<?php

namespace App\Interfaces;

use App\Services\Sms\Dto\SmsDeliveryResult;

interface SmsProviderInterface
{
    /**
     * Send SMS to one or multiple recipients.
     */
    public function send(array|string $phoneNumbers, string $message, string $senderId): SmsDeliveryResult;

    /**
     * Get SMS balance.
     */
    public function getBalance(): array;
}
