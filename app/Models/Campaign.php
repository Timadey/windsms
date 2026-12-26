<?php

namespace App\Models;

use App\Enums\SmsBatchStatus;
use App\Enums\SmsRoute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'message',
        'resend_of_id',
        'versions',
        'sender_id',
        'route',
        'spintax_message',
        'tag_ids',
        'phone_numbers', // New field
        'recipient_type', // New field
        'dispatch_at',
        'status',
        'total_recipients',
        'sent_count',
        'failed_count',
        'delivered_count',
        'undelivered_count',
        'planned_at',
        'price_per_page_kobo',
        'held_kobo',
        'cost_kobo',
        'refunded_kobo',
        'completed_at',
        'pending_count',
        'is_recurring',
        'recurrence_type',
        'recurrence_interval',
        'recurrence_end_date',
        'last_run_at',
        'next_run_at',
    ];

    protected $attributes = [
        'route' => 'promotional',
    ];

    protected $casts = [
        'versions' => 'array',
        'route' => SmsRoute::class,
        'planned_at' => 'datetime',
        'tag_ids' => 'array',
        'dispatch_at' => 'datetime',
        'is_recurring' => 'boolean',
        'recurrence_end_date' => 'datetime',
        'last_run_at' => 'datetime',
        'next_run_at' => 'datetime',
        'completed_at' => 'datetime',
        'phone_numbers' => 'array',
        'price_per_page_kobo' => 'integer',
        'held_kobo' => 'integer',
        'cost_kobo' => 'integer',
        'refunded_kobo' => 'integer',
    ];

    /** Loads what stage() needs, for lists. */
    public function scopeWithTracking(Builder $query): void
    {
        $query->withExists(['smsBatches as is_tracking' => fn ($q) => $q->where('status', SmsBatchStatus::Submitted->value)]);
    }

    public function scopeInStage(Builder $query, string $stage): void
    {
        $landing = fn ($q) => $q->where('completed_at', '>', now()->subHour())
            ->whereHas('smsBatches', fn ($q) => $q->where('status', SmsBatchStatus::Submitted->value));

        match ($stage) {
            'sending' => $query->where(fn ($q) => $q->where('status', 'processing')
                ->orWhere(fn ($q) => $landing($q->where('status', 'completed')))),
            'done' => $query->where('status', 'completed')->whereNot($landing),
            'scheduled' => $query->where('status', 'scheduled'),
            default => null,
        };
    }

    /**
     * What to tell the owner. A campaign is "completed" once the supplier has
     * every message, but to them it is still sending while messages land. A
     * few phones can stay off for days, so that only counts for an hour.
     */
    public function stage(): string
    {
        return match ($this->status) {
            'processing' => 'sending',
            'completed' => match (true) {
                $this->sent_count === 0 && $this->failed_count > 0 => 'failed',
                $this->is_tracking && $this->completed_at?->gt(now()->subHour()) => 'sending',
                default => 'done',
            },
            'scheduled' => $this->is_recurring ? 'repeats' : 'scheduled',
            default => $this->status,
        };
    }

    /** One line in a list of campaigns. */
    public function toRow(): array
    {
        return [
            ...$this->only(['id', 'name', 'total_recipients', 'sent_count', 'delivered_count', 'recurrence_type']),
            'stage' => $this->stage(),
            'at' => ($this->dispatch_at ?? $this->created_at)?->toIso8601String(),
        ];
    }

    public function resends(): HasMany
    {
        return $this->hasMany(self::class, 'resend_of_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CampaignLog::class);
    }

    public function smsBatches(): HasMany
    {
        return $this->hasMany(SmsBatch::class);
    }

    public function campaignLogs(): HasMany
    {
        return $this->hasMany(CampaignLog::class);
    }
}
