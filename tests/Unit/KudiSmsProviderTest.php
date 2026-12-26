<?php

namespace Tests\Unit;

use App\Enums\SmsRoute;
use App\Services\Sms\Providers\KudiSmsProvider;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KudiSmsProviderTest extends TestCase
{
    public function test_promotional_route_sends_many_numbers_and_reads_ids(): void
    {
        Http::preventStrayRequests();
        Http::fake(['my.kudisms.net/api/sms' => Http::response([
            'status' => 'success', 'error_code' => '000', 'cost' => '1,005.60',
            'data' => ['2348030000001|a,2348030000002|b'], 'balance' => '15,585.41',
        ])]);

        $result = (new KudiSmsProvider('k'))->send(['2348030000001', '2348030000002'], 'Hi', 'ACME');

        Http::assertSent(fn ($r) => $r['recipients'] === '2348030000001,2348030000002' && $r['gateway'] === '2');
        $this->assertTrue($result->success);
        $this->assertSame(['2348030000001' => 'a', '2348030000002' => 'b'], $result->messageIds);
        $this->assertEquals(1005.60, $result->creditsCharged);
        $this->assertEquals(15585.41, $result->creditBalance);
    }

    public static function failures(): array
    {
        return [
            'out of supplier credit' => [['error_code' => '109', 'msg' => 'x'], 200, true, false],
            'unapproved sender' => [['error_code' => '188', 'msg' => 'x'], 200, false, false],
            'server error' => ['oops', 502, false, true],
            'success without a body' => ['', 200, false, true],
        ];
    }

    #[DataProvider('failures')]
    public function test_failures_are_classified(array|string $body, int $status, bool $retryable, bool $uncertain): void
    {
        Http::fake(['*' => Http::response($body, $status)]);

        $result = (new KudiSmsProvider('k'))->send('2348030000001', 'Hi', 'ACME', SmsRoute::Corporate);

        $this->assertFalse($result->success);
        $this->assertSame($retryable, $result->retryable);
        $this->assertSame($uncertain, $result->uncertain);
    }
}
