<?php

namespace App\Services\Api;

use App\Exceptions\RefusedException;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApiKeys
{
    /** @return array{0: ApiKey, 1: string} the key, and its secret, which cannot be had again */
    public function create(User $user, string $mode, string $name): array
    {
        return DB::transaction(function () use ($user, $mode, $name) {
            User::whereKey($user->id)->lockForUpdate()->first(); // Two at once must not pass the limit together.
            $limit = config('api.max_keys');

            if ($user->apiKeys()->active()->count() >= $limit) {
                throw new RefusedException('validation_failed', "You can have up to {$limit} keys. Revoke one you do not use first.");
            }

            $secret = ApiKey::generate($mode);

            return [ApiKey::create([
                'user_id' => $user->id,
                'name' => $name,
                'mode' => $mode,
                'hash' => ApiKey::hash($secret),
                'prefix' => substr($secret, 0, 12),
                'last_four' => substr($secret, -4),
            ]), $secret];
        });
    }

    public function revoke(ApiKey $key, User $by): void
    {
        if (! $key->revoked_at) {
            $key->update(['revoked_at' => now()]);
            Log::info('API key revoked', ['key' => $key->id, 'user_id' => $key->user_id, 'by' => $by->id]);
        }
    }
}
