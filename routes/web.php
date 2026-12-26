<?php

use App\Http\Controllers\Admin\BalanceChangeController;
use App\Http\Controllers\Admin\CustomerApiController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DisputeController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\SenderIdController as AdminSenderIdController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignDraftController;
use App\Http\Controllers\ContactImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\EmailCodeController;
use App\Http\Controllers\SenderIdController;
use App\Http\Controllers\SingleSmsController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\TagController;
use App\Services\Wallet\PricingService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', fn (PricingService $pricing) => Inertia::render('welcome', [
    'canRegister' => Features::enabled(Features::registration()),
    'prices' => $pricing->all(),
    'apiUrl' => url('/api/v1'),
]))->name('home');

Route::get('/stories', function () {
    return Inertia::render('stories');
})->name('stories');

Route::get('/pricing', fn (PricingService $pricing) => Inertia::render('pricingpage', [
    'prices' => $pricing->all(),
]))->name('pricing');

Route::get('/contact', function () {
    return Inertia::render('contactpage');
})->name('contact');

Route::get('/privacy', function () {
    return Inertia::render('privacypolicy');
})->name('privacy');

Route::get('/terms', function () {
    return Inertia::render('termspage');
})->name('terms');

// The developer docs. The files are made by `php artisan docs:build`.
Route::controller(DocsController::class)->prefix('docs')->name('docs.')->group(function () {
    Route::get('openapi.yaml', 'openapi')->name('openapi');
    Route::get('collection.json', 'collection')->name('collection');
    Route::get('{page?}', 'show')->name('show');
});

Route::middleware('auth')->group(function () {
    Route::post('email/verify/code', [EmailCodeController::class, 'verify'])->middleware('throttle:10,1,verification.code:')->name('verification.code');
    Route::put('email/verify/address', [EmailCodeController::class, 'changeAddress'])->middleware('throttle:5,60,verification.address:')->name('verification.address');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Subscribers
    Route::get('contacts', [SubscriberController::class, 'index'])->name('subscribers.index');
    Route::post('contacts', [SubscriberController::class, 'store'])->name('subscribers.store');
    Route::get('contacts/all', [TagController::class, 'all'])->name('subscribers.all');
    Route::post('contacts/import', [ContactImportController::class, 'store'])->middleware('throttle:20,1,subscribers.import.store:')->name('subscribers.import.store');
    Route::get('contacts/import', [ContactImportController::class, 'show'])->name('subscribers.import.show');
    Route::put('contacts/import', [ContactImportController::class, 'save'])->name('subscribers.import.save');
    Route::post('contacts/groups', [TagController::class, 'store'])->name('tags.store');
    Route::get('contacts/groups/{tag}', [TagController::class, 'show'])->name('tags.show');
    Route::put('contacts/groups/{tag}', [TagController::class, 'update'])->name('tags.update');
    Route::delete('contacts/groups/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');
    Route::delete('contacts/groups/{tag}/people/{subscriber}', [TagController::class, 'remove'])->name('tags.remove');
    Route::put('contacts/{subscriber}', [SubscriberController::class, 'update'])->name('subscribers.update');
    Route::delete('contacts/{subscriber}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
    Route::redirect('subscribers', '/contacts');
    Route::redirect('tags', '/contacts');

    // Campaigns
    Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::controller(CampaignDraftController::class)->prefix('campaigns/create')->name('campaigns.create')->group(function () {
        Route::get('/', 'who');
        Route::put('/', 'saveWho')->name('.who.save');
        Route::delete('/', 'destroy')->name('.discard');
        Route::post('audience', 'audience')->middleware('throttle:120,1,campaigns.create.audience:')->name('.audience');
        Route::get('message', 'message')->name('.message');
        Route::put('message', 'saveMessage')->name('.message.save');
        Route::get('mixer', 'mixer')->name('.mixer');
        Route::post('mixer', 'mix')->middleware('throttle:mixer')->name('.mix');
        Route::put('mixer', 'keepVersions')->name('.mixer.save');
        Route::get('review', 'review')->name('.review');
        Route::put('review', 'saveReview')->name('.review.save');
        Route::post('test', 'test')->middleware('throttle:5,1,campaigns.create.test:')->name('.test');
    });
    Route::post('campaigns', [CampaignController::class, 'store'])->middleware('throttle:20,1,campaigns.store:')->name('campaigns.store');
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('campaigns/{campaign}/sent', [CampaignController::class, 'sent'])->name('campaigns.sent');
    Route::get('campaigns/{campaign}/report', [CampaignController::class, 'report'])->name('campaigns.report');
    Route::post('campaigns/{campaign}/resend', [CampaignController::class, 'resend'])->middleware('throttle:10,1,campaigns.resend:')->name('campaigns.resend');
    Route::post('campaigns/{campaign}/restart', [CampaignController::class, 'restart'])->middleware('throttle:10,1,campaigns.restart:')->name('campaigns.restart');

    // Single SMS
    Route::get('single-sms', [SingleSmsController::class, 'index'])->name('single-sms.index');
    Route::get('single-sms/create', [SingleSmsController::class, 'create'])->name('single-sms.create');
    Route::post('single-sms', [SingleSmsController::class, 'store'])->middleware('throttle:30,1,single-sms.store:')->name('single-sms.store');
    Route::get('single-sms/search-subscribers', [SingleSmsController::class, 'searchSubscribers'])->name('single-sms.search-subscribers');

    // Billing dashboard
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::put('/billing/reminder', [BillingController::class, 'reminder'])->name('billing.reminder');
    Route::get('/billing/top-up', [BillingController::class, 'create'])->name('billing.top-up.create');
    Route::post('/billing/top-up', [BillingController::class, 'store'])->middleware('throttle:10,1,billing.top-up.store:')->name('billing.top-up.store');
    Route::get('/billing/top-up/{reference}', [BillingController::class, 'show'])->name('billing.top-up.show');
    // Payment callback (after Paystack redirect)
    Route::get('/subscription/payment/callback', [BillingController::class, 'paymentCallback'])
        ->name('subscription.payment.callback');

    // User Sender ID Routes
    Route::resource('sender-ids', SenderIdController::class)->only([
        'index', 'create', 'store', 'show', 'destroy',
    ])->middlewareFor('store', 'throttle:10,60,sender-ids.store:'); // Each request emails the team.

    // Developer API: keys, webhooks and the request log
    Route::controller(DeveloperController::class)->prefix('developers')->name('developers.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('keys', 'storeKey')->middleware('throttle:10,1,developers.keys:')->name('keys.store');
        Route::delete('keys/{key}', 'destroyKey')->whereNumber('key')->name('keys.destroy');
        Route::post('endpoints', 'storeEndpoint')->name('endpoints.store');
        Route::whereNumber('endpoint')->prefix('endpoints/{endpoint}')->name('endpoints.')->group(function () {
            Route::patch('/', 'updateEndpoint')->name('update');
            Route::delete('/', 'destroyEndpoint')->name('destroy');
            Route::post('secret', 'showSecret')->name('secret');
            Route::post('rotate', 'rotateSecret')->name('rotate');
            Route::post('test', 'testEndpoint')->middleware('throttle:20,1,developers.test:')->name('test');
        });
        Route::post('deliveries/{delivery}/resend', 'resend')->whereNumber('delivery')->middleware('throttle:30,1,developers.resend:')->name('deliveries.resend');
    });

    // Admin Sender ID Routes (add middleware for admin)
    Route::middleware(['admin', 'admin.two-factor'])->prefix('admin')->group(function () {
        Route::get('overview', OverviewController::class)->name('admin.overview');
        Route::get('customers', [CustomerController::class, 'index'])->name('admin.customers.index');
        Route::get('customers/{user}', [CustomerController::class, 'show'])->name('admin.customers.show');

        Route::post('customers/{user}/balance', [BalanceChangeController::class, 'store'])->middleware('throttle:6,1,admin.customers.balance:')->name('admin.customers.balance');
        Route::get('balance-changes', [BalanceChangeController::class, 'index'])->name('admin.balance-changes.index');

        Route::patch('customers/{user}/api', [CustomerApiController::class, 'update'])->name('admin.customers.api.update');
        Route::delete('customers/{user}/api-keys/{key}', [CustomerApiController::class, 'revoke'])->whereNumber('key')->name('admin.customers.api-keys.destroy');

        Route::get('sender-ids', [AdminSenderIdController::class, 'index'])->name('admin.sender-ids.index');
        Route::post('sender-ids/{senderId}/approve', [AdminSenderIdController::class, 'approve'])->name('admin.sender-ids.approve');
        Route::post('sender-ids/{senderId}/corporate', [AdminSenderIdController::class, 'toggleCorporate'])->name('admin.sender-ids.corporate');
        Route::post('sender-ids/{senderId}/reject', [AdminSenderIdController::class, 'reject'])->name('admin.sender-ids.reject');
        Route::delete('sender-ids/{senderId}', [AdminSenderIdController::class, 'destroy'])->name('admin.sender-ids.destroy');

        // Disputed payments, and the customers frozen because of them
        Route::get('disputes', [DisputeController::class, 'index'])->name('admin.disputes.index');
        Route::post('disputes/customers/{user}/unfreeze', [DisputeController::class, 'unfreeze'])->name('admin.disputes.unfreeze');
        Route::post('disputes/{dispute}/recover', [DisputeController::class, 'recover'])->name('admin.disputes.recover');

        // Prices per SMS page
        Route::get('pricing', [PricingController::class, 'index'])->name('admin.pricing.index');
        Route::post('pricing', [PricingController::class, 'update'])->name('admin.pricing.update');
        Route::post('pricing/alerts/{alert}/confirm', [PricingController::class, 'confirmCost'])->name('admin.pricing.confirm-cost');
        Route::post('pricing/alerts/{alert}/dismiss', [PricingController::class, 'dismissCost'])->name('admin.pricing.dismiss-cost');

        // Settings
        Route::get('settings', [SettingController::class, 'index'])->name('admin.settings.index');
        Route::post('settings', [SettingController::class, 'update'])->name('admin.settings.update');
    });
});

require __DIR__.'/settings.php';
