<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A campaign that has not been sent. Nothing here is trusted: it is checked
 * in full by StoreCampaignRequest when the user presses Send.
 */
class CampaignDraft extends Model
{
    protected $fillable = ['user_id', 'data'];

    protected $casts = ['data' => 'array'];

    protected $attributes = ['data' => '[]'];

    public static function of(User $user): self
    {
        return self::firstOrNew(['user_id' => $user->id]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function put(array $changes): void
    {
        $this->data = [...$this->data, ...$changes];
        $this->save();
    }

    /** @return string[] the wordings the user ticked */
    public function keptVersions(): array
    {
        return collect($this->get('versions', []))->where('keep', true)->pluck('text')->values()->all();
    }

    public function name(): string
    {
        if ($name = trim((string) $this->get('name'))) {
            return $name;
        }

        $who = match ($this->get('recipient_type')) {
            'all' => 'All contacts',
            'tags' => $this->user->tags()->whereIn('id', $this->get('tag_ids', []))->pluck('name')->join(', ', ' and ') ?: 'Campaign',
            default => 'Campaign',
        };

        return mb_strimwidth($who, 0, 60, '…').', '.now()->format('j M');
    }

    /** In the form CampaignService and CampaignQuoteService take. */
    public function toCampaign(): array
    {
        $later = $this->get('dispatch_at');

        return [
            'name' => $this->name(),
            'message' => $this->get('message'),
            'versions' => $this->keptVersions() ?: null,
            'route' => $this->get('route', 'promotional'),
            'sender_id' => $this->get('sender_id'),
            'recipient_type' => $this->get('recipient_type'),
            'tag_ids' => $this->get('tag_ids'),
            'phone_numbers' => $this->get('phone_numbers'),
            'dispatch_now' => ! $later,
            'dispatch_at' => $later,
            'is_recurring' => $later && $this->get('recurrence_type'),
            'recurrence_type' => $later ? $this->get('recurrence_type') : null,
            'recurrence_interval' => $later ? $this->get('recurrence_interval') : null,
            'recurrence_end_date' => $later && $this->get('recurrence_type') ? $this->get('recurrence_end_date') : null,
        ];
    }
}
