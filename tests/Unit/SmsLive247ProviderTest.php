<?php

namespace Tests\Unit;

use App\Services\Sms\Providers\SmsLive247Provider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsLive247ProviderTest extends TestCase
{
    private function provider(): SmsLive247Provider
    {
        return new SmsLive247Provider('MA-test-api-key');
    }

    public function test_send_posts_to_v5_batch_endpoint_with_bearer_header(): void
    {
        Http::fake([
            'api.smslive247.com/*' => Http::response([
                'data' => [
                    'batchID' => 12345,
                    'senderID' => 'WINDSMS',
                    'messageText' => 'Hello',
                    'messageParts' => 1,
                    'totalProcessed' => 2,
                    'totalFailed' => 0,
                    'creditsCharged' => 2.5,
                    'creditBalance' => 98.5,
                    'status' => 'completed',
                ],
            ], 200),
        ]);

        $result = $this->provider()->send(['2348012345678', '2348098765432'], 'Hello', 'WINDSMS');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.smslive247.com/api/v5/sms/batch'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer MA-test-api-key')
                && $request['senderID'] === 'WINDSMS'
                && $request['messageText'] === 'Hello'
                && $request['phoneNumbers'] === ['2348012345678', '2348098765432'];
        });

        $this->assertTrue($result->success);
        $this->assertEquals(12345, $result->batchId);
        $this->assertEquals(1, $result->messageParts);
        $this->assertEquals(2.5, $result->creditsCharged);
        $this->assertEquals(98.5, $result->creditBalance);
    }

    public function test_an_unregistered_sender_id_is_a_clear_no_but_other_server_errors_are_not(): void
    {
        Http::fake(['api.smslive247.com/*' => Http::sequence()
            ->push(['code' => 500, 'message' => 'Invalid Sender ID. You can only send messages using a registered Sender ID.'], 500)
            ->push(['code' => 500, 'message' => 'Something went wrong'], 500)]);

        $refused = $this->provider()->send('2348012345678', 'Hello', 'WINDSMS');
        $unknown = $this->provider()->send('2348012345678', 'Hello', 'WINDSMS');

        $this->assertSame([false, false, false], [$refused->success, $refused->uncertain, $refused->retryable]);
        $this->assertTrue($unknown->uncertain);
    }

    public function test_send_returns_failure_on_error(): void
    {
        Http::fake([
            'api.smslive247.com/*' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $result = $this->provider()->send('2348012345678', 'Hello', 'WINDSMS');

        $this->assertFalse($result->success);
        $this->assertNotNull($result->error);
    }

    public function test_get_balance_hits_v5_accounts_self_endpoint(): void
    {
        Http::fake([
            'api.smslive247.com/*' => Http::response([
                'data' => [
                    'accountID' => 'acct_1',
                    'credits' => 500.0,
                ],
            ], 200),
        ]);

        $result = $this->provider()->getBalance();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.smslive247.com/api/v5/accounts/self'
                && $request->method() === 'GET'
                && $request->hasHeader('Authorization', 'Bearer MA-test-api-key');
        });

        $this->assertTrue($result['success']);
        $this->assertEquals(500.0, $result['balance']);
    }
}
