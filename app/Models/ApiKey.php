<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiKey extends Model
{
    public const LIVE = 'live';

    public const TEST = 'test';

    protected $guarded = ['id'];

    protected $hidden = ['hash'];

    protected $casts = [
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    public function isTest(): bool
    {
        return $this->mode === self::TEST;
    }

    /** A new secret, which is never stored. */
    public static function generate(string $mode): string
    {
        $letters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

        return "wsk_{$mode}_".implode('', array_map(fn () => $letters[random_int(0, 61)], range(1, 40)));
    }

    public static function hash(string $secret): string
    {
        return hash_hmac('sha256', $secret, (string) config('app.key'));
    }

    public static function findBySecret(string $secret): ?self
    {
        return preg_match('/^wsk_(live|test)_[0-9A-Za-z]{40}$/', $secret) ? self::where('hash', self::hash($secret))->first() : null;
    }

    /** What we show: enough to tell keys apart, not to use one. */
    public function label(): string
    {
        return "{$this->prefix}…{$this->last_four}";
    }
}
