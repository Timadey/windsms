<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'credit_balance',
        'is_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'credit_balance' => 'decimal:2',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Relationships
     */
    public function campaigns(): User|HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function subscribers(): HasMany
    {
        return $this->hasMany(Subscriber::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /**
     * Add credits to the user's balance.
     */
    public function creditCredits(float $units): void
    {
        DB::table('users')
            ->where('id', $this->id)
            ->increment('credit_balance', $units);

        $this->refresh();
    }

    /**
     * Atomically deduct credits from the balance when sufficient.
     *
     * Returns true when the debit succeeded, false when the balance was
     * too low (nothing changed).
     */
    public function tryDebitCredits(float $units): bool
    {
        $affected = DB::table('users')
            ->where('id', $this->id)
            ->where('credit_balance', '>=', $units)
            ->decrement('credit_balance', $units);

        if ($affected > 0) {
            $this->refresh();

            return true;
        }

        return false;
    }

    /**
     * Check whether the user has at least the given number of credits.
     */
    public function hasEnoughCredits(float $units): bool
    {
        return (float) $this->credit_balance >= $units;
    }
}
