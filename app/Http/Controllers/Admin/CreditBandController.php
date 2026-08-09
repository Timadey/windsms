<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditBand;
use App\Services\CreditChargeService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CreditBandController extends Controller
{
    public function __construct(
        private SettingsService $settingsService
    ) {}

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
                'sms_price_per_part' => $this->settingsService->get(CreditChargeService::SETTING_PRICE_PER_PART, 5.0),
                'credit_markup_percent' => $this->settingsService->get(CreditChargeService::SETTING_MARKUP_PERCENT, 0.0),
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

        $this->settingsService->set(
            CreditChargeService::SETTING_PRICE_PER_PART,
            $validated['sms_price_per_part'],
            'string',
            'credits'
        );
        $this->settingsService->set(
            CreditChargeService::SETTING_MARKUP_PERCENT,
            $validated['credit_markup_percent'],
            'string',
            'credits'
        );

        return redirect()->back()->with('success', 'Pricing settings updated successfully.');
    }
}
