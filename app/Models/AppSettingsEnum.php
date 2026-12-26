<?php

namespace App\Models;

use Timadey\LazySettings\Attributes\Setting;
use Timadey\LazySettings\Casts\SettingType;
use Timadey\LazySettings\Concerns\HasSettingAttributes;
use Timadey\LazySettings\Contracts\SettingKey;

enum AppSettingsEnum: string implements SettingKey
{
    use HasSettingAttributes;

    #[Setting(type: SettingType::Enum, default: 'smslive247', allowed: ['smslive247', 'kudisms', 'mtn'])]
    case SMS_PROVIDER = 'sms_provider'; // Promotional route

    #[Setting(type: SettingType::Enum, default: 'kudisms', allowed: ['kudisms'])]
    case SMS_PROVIDER_CORPORATE = 'sms_provider_corporate';

    #[Setting(type: SettingType::String, default: '', encrypt: true)]
    case SMSLIVE247_API_KEY = 'smslive247_api_key';

    #[Setting(type: SettingType::String, default: '', encrypt: true)]
    case KUDISMS_API_KEY = 'kudisms_api_key';

    // What the supplier charges us, in kobo per SMS page. 0 means not entered,
    // which blocks sending on that route.
    #[Setting(type: SettingType::Int, default: 0)]
    case SUPPLIER_COST_PROMOTIONAL = 'supplier_cost_promotional_kobo';

    #[Setting(type: SettingType::Int, default: 0)]
    case SUPPLIER_COST_CORPORATE = 'supplier_cost_corporate_kobo';

    // Unix time each cost was last changed.
    #[Setting(type: SettingType::Int, default: 0)]
    case SUPPLIER_COST_PROMOTIONAL_SET_AT = 'supplier_cost_promotional_set_at';

    #[Setting(type: SettingType::Int, default: 0)]
    case SUPPLIER_COST_CORPORATE_SET_AT = 'supplier_cost_corporate_set_at';

    // Added on top of cost, in hundredths of a percent.
    #[Setting(type: SettingType::Int, default: 0)]
    case MARKUP_BASIS_POINTS = 'markup_basis_points';
}
