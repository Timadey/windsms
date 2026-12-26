<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\KudiSmsWebhookController;

// Webhook route (no auth middleware - Paystack calls this)
Route::middleware('paystack.webhook')->post('/webhooks/paystack/subscription', [BillingController::class, 'webhook'])
    ->name('webhooks.paystack.subscription');

// KudiSMS delivery updates; authenticated by the secret in the path
Route::post('/webhooks/sms/kudisms/{secret}', KudiSmsWebhookController::class)
    ->name('webhooks.sms.kudisms');
