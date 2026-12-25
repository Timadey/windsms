<?php

namespace Tests\Feature;

use App\Models\CreditBand;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CreditPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CreditPurchaseTest extends TestCase
{
    use RefreshDatabase;

    private function setUpBands(): void
    {
        CreditBand::factory()->create(['min_units' => 100, 'price_per_unit' => 5.00]);
        CreditBand::factory()->create(['min_units' => 500, 'price_per_unit' => 4.50]);
        CreditBand::factory()->create(['min_units' => 1000, 'price_per_unit' => 4.00]);
    }

    public function test_initialize_creates_pending_transaction_with_band_pricing(): void
    {
        $this->setUpBands();
        $user = User::factory()->create(['credit_balance' => 0]);

        Http::fake([
            'api.paystack.co/*' => Http::response([
                'status' => true,
                'message' => 'Authorization URL created',
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/abc123',
                    'access_code' => 'abc123',
                    'reference' => 'ref123',
                ],
            ], 200),
        ]);

        $service = app(CreditPaymentService::class);
        $result = $service->initializeCreditPurchase($user, 250);

        $this->assertTrue($result['success']);
        $this->assertEquals(250, $result['units']);
        $this->assertEquals(1250.0, $result['amount']); // 250 * 5.00

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'type' => Transaction::TYPE_CREDIT_PURCHASE,
            'amount' => 1250.00,
            'units' => 250,
            'price_per_unit' => 5.00,
            'status' => Transaction::STATUS_PENDING,
            'payment_method' => 'paystack',
        ]);
    }

    public function test_initialize_uses_next_band_for_higher_quantities(): void
    {
        $this->setUpBands();
        $user = User::factory()->create();

        Http::fake(['*' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/def456',
                'access_code' => 'def456',
                'reference' => 'ref456',
            ],
        ], 200)]);

        $service = app(CreditPaymentService::class);
        $result = $service->initializeCreditPurchase($user, 1000);

        $this->assertTrue($result['success']);
        $this->assertEquals(4000.0, $result['amount']); // 1000 * 4.00
    }

    public function test_initialize_rejects_purchase_below_minimum(): void
    {
        $this->setUpBands();
        $user = User::factory()->create();

        $service = app(CreditPaymentService::class);
        $result = $service->initializeCreditPurchase($user, 50);

        $this->assertFalse($result['success']);
        $this->assertDatabaseMissing('transactions', ['user_id' => $user->id]);
    }

    public function test_webhook_processes_successful_purchase_and_credits_balance(): void
    {
        $this->setUpBands();
        $user = User::factory()->create(['credit_balance' => 0]);

        Http::fake(['*' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/ghi789',
                'access_code' => 'ghi789',
                'reference' => 'ref789',
            ],
        ], 200)]);

        $service = app(CreditPaymentService::class);
        $result = $service->initializeCreditPurchase($user, 500);
        $reference = $result['reference'];

        $webhook = [
            'event' => 'charge.success',
            'data' => [
                'reference' => $reference,
                'status' => 'success',
                'amount' => 225000, // 500 * 4.50 in kobo
                'currency' => 'NGN',
            ],
        ];

        $process = $service->processCreditWebhook($webhook);

        $this->assertTrue($process['success']);
        $this->assertEquals(500, (float) $user->fresh()->credit_balance);

        $this->assertDatabaseHas('transactions', [
            'reference' => $reference,
            'status' => Transaction::STATUS_COMPLETED,
        ]);
    }

    public function test_webhook_is_idempotent(): void
    {
        $this->setUpBands();
        $user = User::factory()->create(['credit_balance' => 0]);

        Http::fake(['*' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/jkl101',
                'access_code' => 'jkl101',
                'reference' => 'ref101',
            ],
        ], 200)]);

        $service = app(CreditPaymentService::class);
        $result = $service->initializeCreditPurchase($user, 100);
        $reference = $result['reference'];

        $webhook = [
            'event' => 'charge.success',
            'data' => [
                'reference' => $reference,
                'status' => 'success',
                'amount' => 50000,
                'currency' => 'NGN',
            ],
        ];

        $service->processCreditWebhook($webhook);
        $second = $service->processCreditWebhook($webhook);

        $this->assertFalse($second['success']);
        $this->assertEquals(100, (float) $user->fresh()->credit_balance);
    }

    public function test_webhook_rejects_amount_mismatch(): void
    {
        $this->setUpBands();
        $user = User::factory()->create(['credit_balance' => 0]);

        Http::fake(['*' => Http::response([
            'status' => true,
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/mno202',
                'access_code' => 'mno202',
                'reference' => 'ref202',
            ],
        ], 200)]);

        $service = app(CreditPaymentService::class);
        $result = $service->initializeCreditPurchase($user, 100);
        $reference = $result['reference'];

        $webhook = [
            'event' => 'charge.success',
            'data' => [
                'reference' => $reference,
                'status' => 'success',
                'amount' => 10000, // expected 50000
                'currency' => 'NGN',
            ],
        ];

        $process = $service->processCreditWebhook($webhook);

        $this->assertFalse($process['success']);
        $this->assertEquals(0, (float) $user->fresh()->credit_balance);
    }

    public function test_purchase_endpoint_requires_authentication(): void
    {
        $this->setUpBands();

        $this->post(route('billing.purchase'))->assertRedirect(route('login'));
    }
}
