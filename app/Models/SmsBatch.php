<?php

namespace App\Models;

use App\Enums\SmsBatchStatus;
use App\Enums\SmsRoute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One request to an SMS provider: a single text sent to one or more numbers.
 */
class SmsBatch extends Model
{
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
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CampaignLog::class);
    }

    /**
     * Atomically take the batch from one status to another, if it is due.
     * Only one worker can win, which is what prevents double submissions.
     */
    public function claim(SmsBatchStatus $from, array $changes): bool
    {
        $claimed = static::whereKey($this->id)
            ->where('status', $from->value)
            ->where(fn ($q) => $q->whereNull('next_action_at')->orWhere('next_action_at', '<=', now()))
            ->update($changes + ['updated_at' => now()]) === 1;

        if ($claimed) {
            $this->refresh();
        }

        return $claimed;
    }
}
