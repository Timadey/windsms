<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmsPartsTest extends TestCase
{
    public static function messages(): array
    {
        return [
            'empty' => ['', 1],
            'one full part' => [str_repeat('a', 160), 1],
            'split parts hold 153' => [str_repeat('a', 307), 3],
            'naira sign forces 70' => ['₦'.str_repeat('a', 99), 2],
            'extension characters count twice' => [str_repeat('€', 81), 2],
            'emoji take two units' => [str_repeat('😀', 36), 2],
        ];
    }

    #[DataProvider('messages')]
    public function test_parts(string $message, int $expected): void
    {
        $this->assertSame($expected, determineNumberOfSms(1, $message));
    }
}
