<?php

namespace App\Console\Commands;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Services\Sms\Providers\SmsLive247Provider;
use Illuminate\Console\Command;

/**
 * Sends one real, paid SMS to find out what the supplier reports as its cost.
 * Works while SMS_FAKE is on, and leaves it on for everything else.
 */
class TestSmsLive247 extends Command
{
    protected $signature = 'sms:test-smslive247';

    protected $description = 'Send ONE real paid SMS through SMSLive247 and show what it cost';

    public function handle(): int
    {
        $key = AppSettings::get(AppSettingsEnum::SMSLIVE247_API_KEY) ?: config('sms.smslive247_api_key');
        $sender = config('sms.smslive247_test.sender_id');
        $phone = formatPhoneNumber((string) config('sms.smslive247_test.phone'), false);

        if (! $key || ! $sender || ! preg_match('/^234[789][01]\d{8}$/', $phone)) {
            $this->error('Fill in SMSLIVE247_API_KEY, SMSLIVE247_TEST_SENDER_ID and SMSLIVE247_TEST_PHONE in .env first.');

            return self::FAILURE;
        }

        if (! $this->confirm("Send one real, paid SMS to {$phone} from {$sender}?")) {
            return self::FAILURE;
        }

        $result = (new SmsLive247Provider((string) $key))->send($phone, 'WindSMS test message.', $sender);

        if (! $result->success) {
            $this->error('Not confirmed as sent: '.$result->error);

            return self::FAILURE;
        }

        $this->table(['Batch', 'Charge reported', 'Balance after'], [
            [$result->batchId, $result->creditsCharged ?? 'not reported', $result->creditBalance ?? 'not reported'],
        ]);
        $this->line('Compare these with the wallet on the SMSLive247 website to see whether they are Naira or units.');

        return self::SUCCESS;
    }
}
