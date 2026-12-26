<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailCodeService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmailCodeController extends Controller
{
    public function __construct(private EmailCodeService $codes) {}

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->validate(['code' => ['required', 'digits:6']], ['code.*' => 'Enter the 6 digits from the email.']);

        if (! $this->codes->check($user, $request->string('code'))) {
            throw ValidationException::withMessages([
                'code' => 'That code is wrong or has expired. Check it, or ask for a new one.',
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->intended(route('dashboard'));
    }

    /** For someone who mistyped their address when signing up. */
    public function changeAddress(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasVerifiedEmail(), 403);

        $data = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->update($data);
        $this->codes->forget($user);
        $this->codes->send($user);

        return back()->with('status', 'code-sent');
    }
}
