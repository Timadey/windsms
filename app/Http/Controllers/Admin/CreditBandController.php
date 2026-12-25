<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\CreditBand;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CreditBandController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/credit-bands/index', [
            'bands' => CreditBand::orderBy('min_units')->get()->map(function ($band) {
                return [
                    'id' => $band->id,
                    'min_units' => $band->min_units,
                    'price_per_unit' => $band->price_per_unit,
                    'is_active' => $band->is_active,
                ];
            }),
            'settings' => [
                'sms_price_per_part' => AppSettings::get(AppSettingsEnum::SMS_PRICE_PER_PART),
                'credit_markup_percent' => AppSettings::get(AppSettingsEnum::CREDIT_MARKUP_PERCENT),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'min_units' => [
                'required', 'integer', 'min:1',
                Rule::unique('credit_bands', 'min_units')->where('is_active', true),
            ],
            'price_per_unit' => 'required|numeric|min:0.01',
        ]);

        CreditBand::create([
            'min_units' => $validated['min_units'],
            'price_per_unit' => $validated['price_per_unit'],
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Price band created successfully.');
    }

    public function update(Request $request, CreditBand $creditBand)
    {
        $validated = $request->validate([
            'min_units' => [
                'required', 'integer', 'min:1',
                Rule::unique('credit_bands', 'min_units')->where('is_active', true)->ignore($creditBand->id),
            ],
            'price_per_unit' => 'required|numeric|min:0.01',
            'is_active' => 'sometimes|boolean',
        ]);

        $creditBand->update([
            'min_units' => $validated['min_units'],
            'price_per_unit' => $validated['price_per_unit'],
            'is_active' => $request->boolean('is_active'),
        ]);

        // Also allow updating the pricing settings in the same request
        if ($request->has('settings')) {
            $this->updateSettings($request->input('settings', []));
        }

        return redirect()->back()->with('success', 'Price band updated successfully.');
    }

    public function destroy(CreditBand $creditBand)
    {
        $creditBand->delete();

        return redirect()->back()->with('success', 'Price band deleted successfully.');
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'sms_price_per_part' => 'required|numeric|min:0.01',
            'credit_markup_percent' => 'required|numeric|min:0',
        ]);

        $this->storeSettings($validated);

        return redirect()->back()->with('success', 'Pricing settings updated successfully.');
    }

    private function storeSettings(array $validated): void
    {
        AppSettings::set(AppSettingsEnum::SMS_PRICE_PER_PART, $validated['sms_price_per_part']);
        AppSettings::set(AppSettingsEnum::CREDIT_MARKUP_PERCENT, $validated['credit_markup_percent']);
    }
}
