<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\EmailCodeService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'business_name',
        'phone',
        'email',
        'password',
        'low_balance_kobo',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'credit_balance',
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
            'wallet_balance_kobo' => 'integer',
            'wallet_held_kobo' => 'integer',
            'is_admin' => 'boolean',
            'wallet_frozen_at' => 'datetime',
            'api_disabled_at' => 'datetime',
            'api_limit_lifted_at' => 'datetime',
        ];
    }

    /** Fortify and Laravel both call this; we send a code instead of a link. */
    public function sendEmailVerificationNotification(): void
    {
        app(EmailCodeService::class)->send($this);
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

    public function senderIds(): HasMany
    {
        return $this->hasMany(SenderId::class);
    }

    /** Asked of the database, as a dispute can arrive at any moment. */
    public static function isFrozen(int $id): bool
    {
        return self::whereKey($id)->whereNotNull('wallet_frozen_at')->exists();
    }

    public function paymentDisputes(): HasMany
    {
        return $this->hasMany(PaymentDispute::class)->latest('id');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    public function webhookEndpoints(): HasMany
    {
        return $this->hasMany(WebhookEndpoint::class);
    }

    public function walletEntries(): HasMany
    {
        return $this->hasMany(WalletEntry::class);
    }
}
