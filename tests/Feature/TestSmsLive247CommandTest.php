<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TestSmsLive247CommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake(['*/sms/batch' => Http::response(['id' => 'b1', 'walletCharge' => 3.5, 'walletBalance' => 96.5])]);
        config(['sms.smslive247_api_key' => null, 'sms.smslive247_test' => ['sender_id' => null, 'phone' => null]]);
    }

    public function test_it_sends_nothing_until_configured_and_confirmed(): void
    {
        $this->artisan('sms:test-smslive247')->assertFailed();

        config(['sms.smslive247_api_key' => 'k', 'sms.smslive247_test' => ['sender_id' => 'ACME', 'phone' => '08030000001']]);
        $this->artisan('sms:test-smslive247')
            ->expectsConfirmation('Send one real, paid SMS to 2348030000001 from ACME?', 'no')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_it_sends_one_message_with_the_env_key(): void
    {
        config(['sms.smslive247_api_key' => 'k', 'sms.smslive247_test' => ['sender_id' => 'ACME', 'phone' => '08030000001']]);

        $this->artisan('sms:test-smslive247')
            ->expectsConfirmation('Send one real, paid SMS to 2348030000001 from ACME?', 'yes')
            ->expectsOutputToContain('3.5')
            ->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['phoneNumbers'] === ['2348030000001'] && str_contains(implode(' ', array_merge(...array_values($r->headers()))), 'k'));
        $this->assertTrue(config('sms.fake'));
    }
}
