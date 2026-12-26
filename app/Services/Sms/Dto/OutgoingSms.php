<?php

namespace App\Services\Sms\Dto;

use App\Enums\SmsRoute;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Support\Carbon;

/** One text on its way to one or more numbers, outside a campaign. */
readonly class OutgoingSms
{
    /** @param  string[]  $numbers  once each */
    public function __construct(
        public User $user,
        public SmsRoute $route,
        public string $text,
        public array $numbers,
        public string $senderId,
        public ?int $subscriberId = null,
        public ?ApiKey $apiKey = null,
        public ?string $sendId = null,
        public ?string $reference = null,
        public ?Carbon $notBefore = null,
    ) {}

    public function isTest(): bool
    {
        return (bool) $this->apiKey?->isTest();
    }
}
