<?php

namespace App\Models;

use App\Enums\SmsBatchStatus;
use App\Enums\SmsRoute;
use App\Models\Scopes\HidesTestMessages;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One request to an SMS provider: a single text sent to one or more numbers.
 */
#[ScopedBy(HidesTestMessages::class)]
class SmsBatch extends Model
{
    public const FROM_API = 'api';

    protected $guarded = ['id'];

    protected $casts = [
        'route' => SmsRoute::class,
        'status' => SmsBatchStatus::class,
        'message_parts' => 'integer',
        'recipient_count' => 'integer',
        'provider_cost_kobo' => 'integer',
        'next_action_at' => 'datetime',
        'submitted_at' => 'datetime',
        'completed_at' => 'datetime',
        'is_test' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function isFromApi(): bool
    {
        return $this->source === self::FROM_API;
    }

    public function logs(): HasMany
    {
        // A test batch's messages are test messages too.
        return $this->hasMany(CampaignLog::class)->withoutGlobalScope(HidesTestMessages::class);
    }

    /**
     * Atomically take the batch from one status to another, if it is due.
     * Only one worker can win, which is what prevents double submissions.
     */
    public function claim(SmsBatchStatus $from, array $changes): bool
    {
        $claimed = static::withTests()->whereKey($this->id)
            ->where('status', $from->value)
            ->where(fn ($q) => $q->whereNull('next_action_at')->orWhere('next_action_at', '<=', now()))
            ->update($changes + ['updated_at' => now()]) === 1;

        if ($claimed) {
            $this->refresh();
        }

        return $claimed;
    }
}
