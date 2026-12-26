<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The audit record of an admin adding to or taking from a customer's wallet.
 * The database refuses to change or delete one; see its migration.
 */
class BalanceChange extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'amount_kobo' => 'integer',
        'balance_before_kobo' => 'integer',
        'balance_after_kobo' => 'integer',
    ];
}
