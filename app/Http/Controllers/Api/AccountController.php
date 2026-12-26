<?php

namespace App\Http\Controllers\Api;

use App\Services\Wallet\PricingService;
use App\Support\Api\Examples;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;

#[Group('Account', 'Your wallet and what messages cost.')]
class AccountController extends ApiController
{
    #[Endpoint('Get your balance', 'held_kobo is money set aside for messages still waiting for a result. Test keys see the real balance but never change it.')]
    #[Response(Examples::BALANCE)]
    public function balance(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'object' => 'balance',
            'mode' => $this->key($request)->mode,
            'balance_kobo' => $user->wallet_balance_kobo,
            'held_kobo' => $user->wallet_held_kobo,
            'currency' => 'NGN',
            'frozen' => $user->wallet_frozen_at !== null,
            'low_balance_alert_kobo' => $user->low_balance_kobo,
        ]);
    }

    #[Endpoint('Get prices', 'The price of one page on each route. null means the route is not open yet.')]
    #[Response(Examples::PRICING)]
    public function pricing(PricingService $pricing): JsonResponse
    {
        return response()->json([
            'object' => 'pricing',
            'currency' => 'NGN',
            'routes' => array_map(fn (?int $kobo) => ['price_per_page_kobo' => $kobo], $pricing->all()),
        ]);
    }
}
