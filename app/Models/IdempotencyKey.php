<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'locked_until' => 'datetime',
        'response' => 'encrypted', // Holds phone numbers, and the secret of a new webhook endpoint.
    ];
}
