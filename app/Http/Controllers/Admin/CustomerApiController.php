<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Api\ApiKeys;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** What an admin can do about a customer's use of the API. */
class CustomerApiController extends Controller
{
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'limit_lifted' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['enabled'])) {
            $user->forceFill(['api_disabled_at' => $data['enabled'] ? null : now()]);
        }

        if (isset($data['limit_lifted'])) {
            $user->forceFill(['api_limit_lifted_at' => $data['limit_lifted'] ? now() : null]);
        }

        $user->save();
        Log::info('API access changed', ['user_id' => $user->id, 'admin_id' => $request->user()->id] + $data);

        return back()->with('success', 'API access updated.');
    }

    public function revoke(Request $request, User $user, int $key, ApiKeys $keys)
    {
        $keys->revoke($user->apiKeys()->findOrFail($key), $request->user());

        return back()->with('success', 'Key revoked. It stopped working at once.');
    }
}
