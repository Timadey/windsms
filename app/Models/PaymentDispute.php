<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A customer asked their bank to take a top up back. */
class PaymentDispute extends Model
{
    /** Paystack's word for the bank siding with us. */
    public const WON = 'declined';

    protected $guarded = ['id'];

    protected $casts = [
        'amount_kobo' => 'integer',
        'due_at' => 'datetime',
        'resolved_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function state(): string
    {
        return match (true) {
            $this->resolved_at === null => 'open',
            $this->resolution === self::WON => 'won',
            default => 'lost',
        };
    }
}
