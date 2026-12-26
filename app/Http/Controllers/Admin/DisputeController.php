<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentDispute;
use App\Models\User;
use App\Services\Wallet\DisputeService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DisputeController extends Controller
{
    /** Everyone who has disputed a payment, those still frozen first. */
    public function index()
    {
        $customers = User::whereHas('paymentDisputes')
            ->orWhereNotNull('wallet_frozen_at')
            ->with('paymentDisputes.transaction:id,reference,created_at')
            ->orderByRaw('CASE WHEN wallet_frozen_at IS NULL THEN 1 ELSE 0 END')
            ->latest('wallet_frozen_at')
            ->latest('id')
            ->paginate(20)
            ->through(fn (User $user) => [
                ...$user->only(['id', 'name', 'email', 'wallet_balance_kobo']),
                'frozen_at' => $user->wallet_frozen_at?->toIso8601String(),
                'disputes' => $user->paymentDisputes->map(fn (PaymentDispute $dispute) => [
                    ...$dispute->only(['id', 'amount_kobo', 'category']),
                    'state' => $dispute->state(),
                    'reference' => $dispute->transaction->reference,
                    'paid_at' => $dispute->transaction->created_at->toIso8601String(),
                    'due_at' => $dispute->due_at?->toIso8601String(),
                ]),
            ]);

        return Inertia::render('admin/disputes/index', ['customers' => $customers]);
    }

    public function unfreeze(Request $request, User $user, DisputeService $disputes)
    {
        $disputes->unfreeze($user, $request->user());

        return back()->with('success', "{$user->name} can send and top up again.");
    }
}
