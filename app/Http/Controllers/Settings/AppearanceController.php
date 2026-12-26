<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;
use Inertia\Response;

/** Light or dark is kept per device, so it also covers the pages before signing in. */
class AppearanceController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/appearance');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(['appearance' => ['required', 'string', 'in:system,light,dark']]);

        return back()->withCookie(Cookie::forever('appearance', $validated['appearance']));
    }
}
