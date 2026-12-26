<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Services\Ai\AiSettings;
use App\Services\Sms\SmsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'ai' => AiSettings::overview(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable',
            'settings.*.clear' => 'sometimes|boolean',
            'settings.*.group' => 'nullable|string',
        ]);

        foreach ($validated['settings'] as $i => $setting) {
            [$rules, $message] = match (AppSettings::caseForKey($setting['key'])) {
                AppSettingsEnum::SHARED_SENDER_ID => [['max:11', 'regex:/^[A-Za-z0-9 ]+$/'], 'Use up to 11 letters, numbers and spaces.'],
                AppSettingsEnum::PROTECTED_NAMES => [['max:5000', 'regex:/^[A-Za-z0-9 ,\r\n]*$/'], 'Use letters, numbers and spaces, with a comma between names.'],
                AppSettingsEnum::LOW_SUPPLIER_BALANCE => [['required', 'regex:/^\d{1,9}$/'], 'Enter a whole number, like 5000.'],
                AppSettingsEnum::AI_PROVIDER => [['required', Rule::in([AiSettings::FROM_ENVIRONMENT, ...AiSettings::PROVIDERS])], 'Choose one of the list.'],
                AppSettingsEnum::COHERE_API_KEY, AppSettingsEnum::OPENAI_API_KEY, AppSettingsEnum::GEMINI_API_KEY => [['max:500', 'regex:/^[\x21-\x7E]+$/'], 'This does not look like an API key. Check for spaces.'],
                AppSettingsEnum::COHERE_MODEL, AppSettingsEnum::OPENAI_MODEL, AppSettingsEnum::GEMINI_MODEL => [['max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9._:-]*$/'], 'This does not look like a model name.'],
                default => [null, null],
            };

            if ($rules) {
                $request->validate(["settings.{$i}.value" => ['nullable', 'string', ...$rules]], ["settings.{$i}.value.*" => $message]);
                $validated['settings'][$i]['value'] = (string) $setting['value'];
            }
        }

        foreach ($validated['settings'] as $setting) {
            $case = AppSettings::caseForKey($setting['key']);

            if ($case?->encrypt() && ($setting['clear'] ?? false)) {
                AppSettings::forget($case);

                continue;
            }

            // Skip blank values for sensitive settings so a masked field
            // does not wipe the stored secret.
            if ($case?->encrypt() && ($setting['value'] === '' || $setting['value'] === null)) {
                continue;
            }

            AppSettings::setByKey($setting['key'], $case === AppSettingsEnum::LOW_SUPPLIER_BALANCE ? (int) $setting['value'] : $setting['value']);
        }

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }
}
