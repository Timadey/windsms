<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    ];

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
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
        return $this->belongsTo(SmsBatch::class);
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
