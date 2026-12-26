<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Models\Scopes\HidesTestMessages;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy(HidesTestMessages::class)]
class CampaignLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'campaign_id',
        'sms_batch_id',
        'provider_message_id',
        'delivery_status',
        'provider_status',
        'delivered_at',
        'subscriber_id',
        'phone_number', // New field
        'message_sent',
        'version',
        'message_parts',
        'price_kobo',
        'billing_status',
        'status',
        'error_message',
        'sent_at',
        'retry_count',
        'next_retry_at',
    ];

    protected $casts = [
        'version' => 'integer',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'delivery_status' => DeliveryStatus::class,
        'next_retry_at' => 'datetime',
        'message_parts' => 'integer',
        'is_test' => 'boolean',
    ];

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /** Sent, with no final answer yet. */
    public function scopeWaiting(Builder $query): void
    {
        $query->where('status', 'sent')
            ->where(fn ($q) => $q->whereNull('delivery_status')->orWhere('delivery_status', DeliveryStatus::Checking->value));
    }

    public function scopeOnDoNotDisturb(Builder $query): void
    {
        $query->whereIn('delivery_status', [DeliveryStatus::Undelivered->value, DeliveryStatus::Checking->value])
            ->where(fn ($q) => $q->whereLike('provider_status', '%dnd%')->orWhereLike('provider_status', '%do not disturb%'));
    }

    /** Why it did not arrive, or null if it has not failed. */
    public function failureReason(): ?string
    {
        if ($this->status !== 'failed' && ! in_array($this->delivery_status, [DeliveryStatus::Undelivered, DeliveryStatus::Checking], true)) {
            return null;
        }

        $detail = str("{$this->provider_status} {$this->error_message}")->lower();

        return match (true) {
            $detail->contains(['dnd', 'do not disturb']) => 'Do Not Disturb',
            $detail->contains(['absent', 'switched off', 'phone off', 'unreachable', 'not reachable']) => 'Phone off',
            $detail->contains('invalid phone number') => 'Not a valid number',
            $detail->contains(['invalid sender', 'sender id is not approved']) => 'Sender ID not accepted',
            $detail->contains('duplicate') => 'Repeated number',
            $detail->contains(['unknown sub', 'not in use', 'unallocated', 'not exist', 'invalid number', 'invalid dest']) => 'Number not in use',
            $this->status === 'failed' => 'Could not be sent',
            default => 'Not delivered',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function smsBatch(): BelongsTo
    {
        return $this->belongsTo(SmsBatch::class)->withoutGlobalScope(HidesTestMessages::class);
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    /**
     * Get the display phone number (from subscriber or manual entry)
     */
    public function getDisplayPhoneNumberAttribute(): string
    {
        return $this->phone_number ?? $this->subscriber?->phone_number ?? 'Unknown';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'sent' => '<span class="badge bg-success">Sent</span>',
            'pending' => '<span class="badge bg-warning">Pending</span>',
            'failed' => '<span class="badge bg-danger">Failed</span>',
            default => '<span class="badge bg-secondary">Unknown</span>',
        };
    }
}
