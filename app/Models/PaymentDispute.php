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

    protected $attributes = ['recovered_kobo' => 0];

    protected $casts = [
        'amount_kobo' => 'integer',
        'recovered_kobo' => 'integer',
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
            str_ends_with((string) $this->resolution, 'accepted') => 'lost',
            default => 'closed', // Without saying how.
        };
    }

    /**
     * What the customer still has from a payment the bank took back. The fee
     * never reached their wallet, so it is not part of it.
     */
    public function owedKobo(): int
    {
        return $this->state() === 'lost' && $this->transaction->isCompleted()
            ? max(0, min($this->amount_kobo, $this->transaction->amount_kobo) - $this->recovered_kobo)
            : 0;
    }
}
