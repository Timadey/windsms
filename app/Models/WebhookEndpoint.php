<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An address on a customer's server that hears about their messages. */
class WebhookEndpoint extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['secret', 'previous_secret'];

    protected $casts = [
        'secret' => 'encrypted',
        'previous_secret' => 'encrypted',
        'previous_secret_until' => 'datetime',
        'events' => 'array',
        'enabled' => 'boolean',
        'failing_since' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    /** @return string[] the secrets to sign with: two for a day after a change */
    public function signingSecrets(): array
    {
        return array_values(array_filter([
            $this->secret,
            $this->previous_secret_until?->isFuture() ? $this->previous_secret : null,
        ]));
    }
}
