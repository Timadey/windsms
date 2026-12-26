<?php

namespace Tests\Unit;

use App\Support\NigerianPhone;
use PHPUnit\Framework\TestCase;

class NigerianPhoneTest extends TestCase
{
    public function test_every_usual_way_of_writing_a_number_is_read(): void
    {
        foreach (['08031234567', '0803 123 4567', '0803-123-4567', '8031234567', '2348031234567', '+234 803 123 4567', '+234 (0) 803 123 4567', '002348031234567', '(0803) 123.4567'] as $raw) {
            $this->assertSame('08031234567', NigerianPhone::normalise($raw), $raw);
        }
    }

    public function test_it_says_what_is_wrong_with_the_rest(): void
    {
        $problems = [
            '0803 123 456' => NigerianPhone::TOO_SHORT,
            '+234 803' => NigerianPhone::TOO_SHORT,
            '' => NigerianPhone::TOO_SHORT,
            '080312345678' => NigerianPhone::TOO_LONG,
            '+44 7700 900123' => NigerianPhone::FOREIGN,
            '0044 7700 900123' => NigerianPhone::FOREIGN,
            '01012345678' => NigerianPhone::NOT_MOBILE,
        ];

        foreach ($problems as $raw => $problem) {
            $this->assertNull(NigerianPhone::normalise((string) $raw), $raw);
            $this->assertSame($problem, NigerianPhone::problem((string) $raw), $raw);
        }
    }
}
