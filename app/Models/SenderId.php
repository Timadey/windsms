<?php

namespace App\Models;

use App\Enums\SmsRoute;
use App\Support\Api\PublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SenderId extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'sender_id',
        'purpose',
        'status',
        'rejection_reason',
        'approved_at',
        'rejected_at',
        'corporate_approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'corporate_approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(fn (self $sender) => $sender->public_id ??= PublicId::make('sid'));
    }

    /**
     * Relationships
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scopes
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Another customer who may already use this name, however it is spelled:
     * phones show "GT Bank" and "gtbank" as good as the same.
     */
    public function approvedElsewhere(): ?self
    {
        return self::approved()->where('user_id', '!=', $this->user_id)
            ->whereRaw("REPLACE(LOWER(sender_id), ' ', '') = ?", [str_replace(' ', '', strtolower($this->sender_id))])
            ->first();
    }

    /** The name for promo messages from people without their own, if an admin has set one. */
    public static function shared(): ?string
    {
        return AppSettings::get(AppSettingsEnum::SHARED_SENDER_ID) ?: null;
    }

    /** Whether this user may send under a name on a route right now. */
    public static function allows(int $userId, ?string $name, SmsRoute $route): bool
    {
        $shared = self::shared();

        if ($shared && $route === SmsRoute::Promotional && ($name === null || $name === $shared)) {
            return true;
        }

        return self::where('user_id', $userId)->where('sender_id', $name)->approved()
            ->when($route === SmsRoute::Corporate, fn ($q) => $q->whereNotNull('corporate_approved_at'))
            ->exists();
    }

    /**
     * Accessors
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'green',
            'pending' => 'yellow',
            'rejected' => 'red',
            default => 'gray',
        };
    }

    public function getIsApprovedAttribute(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Methods
     */
    public function approve(): bool
    {
        return $this->update([
            'status' => 'approved',
            'approved_at' => now(),
            'rejection_reason' => null,
            'rejected_at' => null,
        ]);
    }

    public function reject(string $reason): bool
    {
        return $this->update([
            'status' => 'rejected',
            'rejected_at' => now(),
            'rejection_reason' => $reason,
            'approved_at' => null,
            'corporate_approved_at' => null,
        ]);
    }
}
