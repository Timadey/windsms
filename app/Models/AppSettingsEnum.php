<?php

namespace App\Models;

use Timadey\LazySettings\Attributes\Setting;
use Timadey\LazySettings\Casts\SettingType;
use Timadey\LazySettings\Concerns\HasSettingAttributes;
use Timadey\LazySettings\Contracts\SettingKey;

enum AppSettingsEnum: string implements SettingKey
{
    use HasSettingAttributes;

    #[Setting(type: SettingType::Enum, default: 'mtn', allowed: ['mtn', 'smslive247'])]
    case SMS_PROVIDER = 'sms_provider';

    #[Setting(type: SettingType::String, default: '', encrypt: true)]
    case SMSLIVE247_API_KEY = 'smslive247_api_key';

    #[Setting(type: SettingType::Float, default: 5.0)]
    case SMS_PRICE_PER_PART = 'sms_price_per_part';

    #[Setting(type: SettingType::Float, default: 0.0)]
    case CREDIT_MARKUP_PERCENT = 'credit_markup_percent';
}
