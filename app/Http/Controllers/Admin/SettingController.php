<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Services\Sms\SmsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        $all = AppSettings::allSettings();

        // Never leak secrets to the UI; expose a placeholder instead.
        foreach (AppSettings::enumCases() as $case) {
            if ($case->encrypt()) {
                $all[$case->value] = '';
            }
        }

        return Inertia::render('admin/Settings/Index', [
            'settings' => $all,
            'fakeSms' => (bool) config('sms.fake'),
            'providers' => SmsService::PROVIDERS,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable',
            'settings.*.group' => 'nullable|string',
        ]);

        foreach ($validated['settings'] as $setting) {
            $case = AppSettings::caseForKey($setting['key']);

            // Skip blank values for sensitive settings so a masked field
            // does not wipe the stored secret.
            if ($case?->encrypt() && ($setting['value'] === '' || $setting['value'] === null)) {
                continue;
            }

            AppSettings::setByKey($setting['key'], $setting['value']);
        }

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }
}
