<?php

namespace App\Models;

use App\Enums\SmsRoute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A supplier is charging something other than the cost the admin entered.
 */
class SupplierCostAlert extends Model
{
    public const OPEN = 'open';

    public const CONFIRMED = 'confirmed';

    public const DISMISSED = 'dismissed';

    /** The difference went away by itself. */
    public const RESOLVED = 'resolved';

    protected $guarded = ['id'];

    protected $casts = [
        'route' => SmsRoute::class,
        'expected_kobo' => 'integer',
        'observed_kobo' => 'integer',
    ];

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', self::OPEN);
    }
}
