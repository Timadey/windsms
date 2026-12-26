<?php

namespace App\Notifications;

use App\Enums\SmsRoute;
use App\Models\SupplierCostAlert;
use App\Services\Wallet\PricingService;
use Illuminate\Notifications\Messages\MailMessage;

class SupplierCostChanged extends TeamEmail
{
    private const SUPPLIERS = ['smslive247' => 'SMSLive247', 'kudisms' => 'KudiSMS', 'mtn' => 'MTN', 'fake' => 'The test supplier'];

    public function __construct(public SupplierCostAlert $alert) {}

    public function toMail(object $notifiable): MailMessage
    {
        $markup = app(PricingService::class)->markupBasisPoints();
        $route = $this->alert->route === SmsRoute::Corporate ? 'Corporate' : 'Promo';
        [$old, $new] = [$this->alert->expected_kobo, $this->alert->observed_kobo];

        return self::email('admin-supplier-cost', "Supplier cost changed on {$route}: ".formatNaira($old).' to '.formatNaira($new), [
            'supplier' => self::SUPPLIERS[$this->alert->provider] ?? $this->alert->provider,
            'route' => $route,
            'oldCost' => formatNaira($old),
            'newCost' => formatNaira($new),
            'source' => 'What it charged for our latest messages',
            'customerPrice' => formatNaira(PricingService::price($old, $markup)),
            'markup' => ($markup / 100).'%',
            'newPrice' => formatNaira(PricingService::price($new, $markup)),
            'adminUrl' => route('admin.pricing.index'),
        ]);
    }
}
