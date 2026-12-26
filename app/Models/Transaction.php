<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    // todo: we need to use php enum cases in all places where we have used class constants and in places we have used bare strings
    // Transaction statuses
    const STATUS_PENDING = 'pending';

    const STATUS_COMPLETED = 'completed';

    const STATUS_FAILED = 'failed';

    const STATUS_REFUNDED = 'refunded';

    const STATUS_ABANDONED = 'abandoned';

    // Transaction types
    const TYPE_WALLET_TOP_UP = 'wallet_top_up';

    /** Historical: from before the Naira wallet. */
    const TYPE_CREDIT_PURCHASE = 'credit_purchase';

    protected $fillable = [
        'user_id',
        'type',
        'amount_kobo',
        'fee_kobo',
        'paid_with',
        'return_to',
        'description',
        'status',
        'payment_method',
        'reference',
    ];

    protected $casts = [
        'amount_kobo' => 'integer',
        'fee_kobo' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the transaction
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** What the customer pays, fee included. */
    public function totalKobo(): int
    {
        return $this->amount_kobo + $this->fee_kobo;
    }

    /**
     * Scope for pending transactions
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope for completed transactions
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope for failed transactions
     */
    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Check if transaction is pending
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if transaction is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if transaction is failed
     */
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Mark transaction as completed
     */
    public function markAsCompleted(): bool
    {
        return $this->update(['status' => self::STATUS_COMPLETED]);
    }

    /**
     * Mark transaction as failed
     */
    public function markAsFailed(): bool
    {
        return $this->update(['status' => self::STATUS_FAILED]);
    }

    /**
     * Mark transaction as abandoned
     */
    public function markAsAbandoned(): bool
    {
        return $this->update(['status' => self::STATUS_ABANDONED]);
    }

    /**
     * Get formatted amount
     */
    public function getFormattedAmountAttribute(): string
    {
        return formatNaira((int) $this->amount_kobo);
    }

    /**
     * Get transaction type label
     */
    public function getTypeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_WALLET_TOP_UP => 'Wallet Top-up',
            self::TYPE_CREDIT_PURCHASE => 'Credit Purchase',
            default => ucfirst($this->type),
        };
    }

    /**
     * Get status badge color
     */
    public function getStatusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'yellow',
            self::STATUS_COMPLETED => 'green',
            self::STATUS_FAILED => 'red',
            self::STATUS_REFUNDED => 'blue',
            self::STATUS_ABANDONED => 'gray',
            default => 'gray',
        };
    }
}
