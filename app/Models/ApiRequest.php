<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of the request log. Phone numbers and secrets are masked before they are saved. */
class ApiRequest extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function apiKey(): BelongsTo
    {
        return $this->belongsTo(ApiKey::class);
    }
}
