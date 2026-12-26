<?php

namespace App\Services\Api;

use App\Exceptions\RefusedException;
use App\Jobs\DeliverWebhook;
use App\Models\ApiKey;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Support\Api\PublicId;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Making and changing webhook endpoints, for the API and the Developers page. */
class WebhookEndpoints
{
    public function __construct(private PublicAddress $addresses) {}

    public function rules(string $mode, bool $creating): array
    {
        return [
            'url' => [$creating ? 'required' : 'sometimes', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) use ($mode) {
                if (is_string($value) && $problem = $this->addresses->problem($value, $mode === ApiKey::LIVE)) {
                    $fail($problem);
                }
            }],
            'events' => ['sometimes', 'array', 'min:1', 'list'],
            'events.*' => ['string', 'distinct', Rule::in(EventRecorder::TYPES)],
            'description' => ['sometimes', 'nullable', 'string', 'max:200'],
            ...($creating ? [] : ['enabled' => ['sometimes', 'boolean']]),
        ];
    }

    public function wording(): array
    {
        return [
            'url.required' => 'Enter the address to send events to.',
            'events.min' => 'Choose at least one event.',
            'events.*.in' => 'There is no event called :input.',
        ];
    }

    public function create(User $user, string $mode, array $data): WebhookEndpoint
    {
        return DB::transaction(function () use ($user, $mode, $data) {
            User::whereKey($user->id)->lockForUpdate()->first(); // Two at once must not pass the limit together.
            $limit = config('api.max_endpoints');

            if ($user->webhookEndpoints()->where('mode', $mode)->count() >= $limit) {
                throw new RefusedException('validation_failed', "You can have up to {$limit} {$mode} endpoints. Delete one first.");
            }

            return WebhookEndpoint::create([
                'public_id' => PublicId::make('we'),
                'user_id' => $user->id,
                'mode' => $mode,
                'url' => $data['url'],
                'description' => $data['description'] ?? null,
                'events' => $data['events'] ?? EventRecorder::TYPES,
                'secret' => self::newSecret(),
            ]);
        });
    }

    public function update(WebhookEndpoint $endpoint, array $data): void
    {
        $endpoint->fill($data);

        if ($endpoint->isDirty('enabled') || $endpoint->isDirty('url')) {
            $endpoint->failing_since = null;
        }

        $endpoint->save();
    }

    /** The old secret keeps signing for a day, so nothing is missed in between. */
    public function rotate(WebhookEndpoint $endpoint): void
    {
        $endpoint->update([
            'previous_secret' => $endpoint->secret,
            'previous_secret_until' => now()->addHours(config('api.webhooks.old_secret_hours')),
            'secret' => self::newSecret(),
        ]);
    }

    /** Start again with a delivery, whatever became of it. */
    public function resend(WebhookDelivery $delivery): void
    {
        $delivery->update(['status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now()]);
        DeliverWebhook::dispatch($delivery->id)->afterCommit();
    }

    private static function newSecret(): string
    {
        return 'whsec_'.base64_encode(random_bytes(32));
    }
}
