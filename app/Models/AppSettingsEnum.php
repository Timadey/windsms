<?php

namespace App\Models;

use App\Support\ProtectedNames;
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

    // Promo messages go out under this name for people without their own. The
    // supplier must have registered it. Empty means there is none.
    #[Setting(type: SettingType::String, default: '')]
    case SHARED_SENDER_ID = 'shared_sender_id';

    // Sender IDs nobody can ask for, separated by commas.
    #[Setting(type: SettingType::String, default: ProtectedNames::DEFAULT)]
    case PROTECTED_NAMES = 'protected_names';

    // The team is emailed when a supplier's balance falls below this.
    #[Setting(type: SettingType::Int, default: 5000)]
    case LOW_SUPPLIER_BALANCE = 'low_supplier_balance';

    // The AI mixer. Anything left like this comes from the environment instead.
    #[Setting(type: SettingType::Enum, default: 'env', allowed: ['env', 'cohere', 'openai', 'gemini'])]
    case AI_PROVIDER = 'ai_provider';

    #[Setting(type: SettingType::String, default: '', encrypt: true)]
    case COHERE_API_KEY = 'cohere_api_key';

    #[Setting(type: SettingType::String, default: '')]
    case COHERE_MODEL = 'cohere_model';

    #[Setting(type: SettingType::String, default: '', encrypt: true)]
    case OPENAI_API_KEY = 'openai_api_key';

    #[Setting(type: SettingType::String, default: '')]
    case OPENAI_MODEL = 'openai_model';

    #[Setting(type: SettingType::String, default: '', encrypt: true)]
    case GEMINI_API_KEY = 'gemini_api_key';

    #[Setting(type: SettingType::String, default: '')]
    case GEMINI_MODEL = 'gemini_model';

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
