<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditBand extends Model
{
    use HasFactory;

    protected $fillable = [
        'min_units',
        'price_per_unit',
        'is_active',
    ];

    protected $casts = [
        'min_units' => 'integer',
        'price_per_unit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Scope to only active bands, ordered by minimum units ascending.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('min_units');
    }

    /**
     * Find the band that applies to a given number of units.
     *
     * Threshold-based: each band covers min_units up to the next band's
     * min_units - 1. The top band extends upward indefinitely. Returns null
     * when the quantity is below the lowest active band's minimum.
     */
    public static function findBandForUnits(int $units): ?self
    {
        return self::active()
            ->reorder()
            ->where('min_units', '<=', $units)
            ->orderByDesc('min_units')
            ->first();
    }

    /**
     * Get the minimum purchasable quantity (lowest active band's min_units).
     */
    public static function minimumPurchase(): int
    {
        $lowest = self::active()->first();

        return $lowest?->min_units ?? 0;
    }

    /**
     * Get all active bands as an ordered list.
     */
    public static function activeBands()
    {
        return self::active()->get();
    }
}
