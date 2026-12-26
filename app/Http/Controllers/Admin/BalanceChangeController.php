<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RefusedException;
use App\Http\Controllers\Controller;
use App\Models\BalanceChange;
use App\Models\User;
use App\Services\Wallet\BalanceChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class BalanceChangeController extends Controller
{
    /** Every change ever made, newest first. */
    public function index(Request $request)
    {
        $customer = $request->integer('customer') ?: null;

        return Inertia::render('admin/balance-changes/index', [
            'customer' => $customer ? ['id' => $customer, 'name' => User::whereKey($customer)->value('name') ?? BalanceChange::where('user_id', $customer)->latest('id')->value('user_name') ?? 'Unknown'] : null,
            'changes' => BalanceChange::when($customer, fn ($query) => $query->where('user_id', $customer))
                ->latest('id')->paginate(25)->withQueryString()
                ->through(fn (BalanceChange $change) => [
                    ...$change->only(['id', 'user_id', 'user_name', 'user_email', 'admin_email', 'amount_kobo', 'balance_before_kobo', 'balance_after_kobo', 'reason', 'note', 'ip_address']),
                    'at' => $change->created_at->toIso8601String(),
                ]),
        ]);
    }

    public function store(Request $request, User $user, BalanceChangeService $changes, TwoFactorAuthenticationProvider $twoFactor): RedirectResponse
    {
        $data = $request->validate([
            'request_key' => ['required', 'uuid'],
            'direction' => ['required', 'in:add,deduct'],
            'amount_kobo' => ['required', 'integer', 'min:100'],
            'reason' => ['required', 'string', 'min:3', 'max:120', 'regex:/^[^\r\n]+$/'],
            'note' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'amount_kobo.*' => 'Enter an amount of at least ₦1.',
            'reason.*' => 'Give a reason of 3 to 120 letters. The customer sees it.',
            'password.required' => 'Enter your password.',
            'code.*' => 'Enter the 6 digits from your authenticator app.',
        ]);
        $admin = $request->user();
        $kobo = $data['direction'] === 'add' ? (int) $data['amount_kobo'] : -(int) $data['amount_kobo'];

        if (! Hash::check($data['password'], $admin->password)) {
            $this->refuse($request, $user, 'password', 'The password is incorrect.');
        }

        // A second press finds its own change here, before its used code is refused.
        if (! $changes->alreadyMade($admin, $data['request_key'])) {
            try {
                $changes->check($admin, $user, $kobo); // Before the code, which only works once.

                if (! $this->codeIsRight($admin, $data['code'], $twoFactor)) {
                    $this->refuse($request, $user, 'code', 'That code is wrong or already used. Wait for the next one.');
                }

                $change = $changes->make($admin, $user, $kobo, [
                    'request_key' => $data['request_key'],
                    'reason' => trim($data['reason']),
                    'note' => $data['note'] ?? null,
                    'ip_address' => $request->ip(),
                    'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                ]);
            } catch (RefusedException $e) {
                throw ValidationException::withMessages([$e->param ?? 'amount_kobo' => $e->getMessage()]);
            }

            Log::info('Balance changed by admin', $change->only(['id', 'admin_id', 'user_id', 'amount_kobo']));
        }

        return back()->with('success', formatNaira(abs($kobo)).($kobo > 0 ? " added to {$user->name}'s balance." : " deducted from {$user->name}'s balance."));
    }

    private function codeIsRight(User $admin, string $code, TwoFactorAuthenticationProvider $twoFactor): bool
    {
        return $admin->two_factor_secret
            && $twoFactor->verify(Fortify::currentEncrypter()->decrypt($admin->two_factor_secret), $code);
    }

    /** Someone at an admin's open computer would show up in the log here. */
    private function refuse(Request $request, User $customer, string $field, string $message): never
    {
        Log::warning('Balance change refused', ['admin_id' => $request->user()->id, 'user_id' => $customer->id, 'wrong' => $field, 'ip' => $request->ip()]);

        throw ValidationException::withMessages([$field => $message]);
    }
}
