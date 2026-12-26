<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a user's wallet history. Entries are never changed.
 */
class WalletEntry extends Model
{
    public const TOP_UP = 'top_up';

    public const CHARGE = 'charge';

    public const REFUND = 'refund';

    /** Credited or debited by an admin; see BalanceChange. */
    public const ADJUSTMENT = 'adjustment';

    /** A top up the bank took back. */
    public const DISPUTE = 'dispute';

    protected $guarded = ['id'];

    protected $casts = [
        'message_count' => 'integer',
        'amount_kobo' => 'integer',
        'balance_after_kobo' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
