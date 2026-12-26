<?php

namespace App\Exceptions;

/**
 * Something we will not do, in words written for the customer. The code is
 * what the API answers with; see App\Support\Api\ApiErrors.
 */
class RefusedException extends \Exception
{
    /** @param  array<string, mixed>  $details  extra fields for the API's answer */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly ?string $param = null,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }
}
