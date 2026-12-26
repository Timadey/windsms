<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\SenderIdController;
use App\Http\Controllers\Api\WebhookEndpointController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\KudiSmsWebhookController;
use App\Http\Middleware\Api\AnswerOnce;
use App\Http\Middleware\Api\AuthenticateApiKey;
use App\Http\Middleware\Api\HandleApiRequest;
use App\Http\Middleware\Api\LimitRate;
use Illuminate\Support\Facades\Route;

// Webhook route (no auth middleware - Paystack calls this)
Route::middleware('paystack.webhook')->post('/webhooks/paystack/subscription', [BillingController::class, 'webhook'])
    ->name('webhooks.paystack.subscription');

// KudiSMS delivery updates; authenticated by the secret in the path
Route::post('/webhooks/sms/kudisms/{secret}', KudiSmsWebhookController::class)
    ->name('webhooks.sms.kudisms');

// The public developer API, described in docs/api-spec.md and at /docs. After
// changing it, run `php artisan docs:build`.
Route::middleware([HandleApiRequest::class, AuthenticateApiKey::class])->name('api.')->group(function () {
    Route::post('messages', [MessageController::class, 'store'])->middleware([LimitRate::class.':send', AnswerOnce::class])->name('messages.store');
    Route::post('messages/estimate', [MessageController::class, 'estimate'])->middleware(LimitRate::class.':estimate')->name('messages.estimate');

    Route::middleware(LimitRate::class.':other')->group(function () {
        Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{id}', [MessageController::class, 'show'])->name('messages.show');

        Route::get('balance', [AccountController::class, 'balance'])->name('balance');
        Route::get('pricing', [AccountController::class, 'pricing'])->name('pricing');

        Route::get('sender-ids', [SenderIdController::class, 'index'])->name('sender-ids.index');
        Route::post('sender-ids', [SenderIdController::class, 'store'])->middleware(AnswerOnce::class)->name('sender-ids.store');
        Route::get('sender-ids/{id}', [SenderIdController::class, 'show'])->name('sender-ids.show');

        Route::get('webhook-endpoints', [WebhookEndpointController::class, 'index'])->name('webhook-endpoints.index');
        Route::post('webhook-endpoints', [WebhookEndpointController::class, 'store'])->middleware(AnswerOnce::class)->name('webhook-endpoints.store');
        Route::get('webhook-endpoints/{id}', [WebhookEndpointController::class, 'show'])->name('webhook-endpoints.show');
        Route::patch('webhook-endpoints/{id}', [WebhookEndpointController::class, 'update'])->name('webhook-endpoints.update');
        Route::delete('webhook-endpoints/{id}', [WebhookEndpointController::class, 'destroy'])->name('webhook-endpoints.destroy');
        Route::post('webhook-endpoints/{id}/test', [WebhookEndpointController::class, 'test'])->middleware(AnswerOnce::class)->name('webhook-endpoints.test');
    });
});
