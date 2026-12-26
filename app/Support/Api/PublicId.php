<?php

namespace App\Support\Api;

use Illuminate\Support\Str;

/** Ids developers see, such as msg_01JG7Z4R..., so ours never leave the app. */
class PublicId
{
    public static function make(string $prefix): string
    {
        return $prefix.'_'.Str::ulid();
    }
}
