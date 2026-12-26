<?php

namespace App\Services\Sms\Dto;

use App\Enums\DeliveryStatus;

class RecipientReport
{
    /**
     * @param  DeliveryStatus|null  $status  null while the outcome is not final
     */
    public function __construct(
        public readonly string $phoneNumber,
        public readonly ?DeliveryStatus $status,
        public readonly ?string $providerStatus = null,
        public readonly ?string $messageId = null,
    ) {}
}
