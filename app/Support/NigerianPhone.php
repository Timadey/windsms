<?php

namespace App\Support;

/**
 * Reads Nigerian mobile numbers however people write them, and keeps them as
 * 08031234567.
 */
class NigerianPhone
{
    public const TOO_SHORT = 'too_short';

    public const TOO_LONG = 'too_long';

    public const FOREIGN = 'foreign';

    public const NOT_MOBILE = 'not_mobile';

    /** The number in local form, or null if it is not a Nigerian mobile. */
    public static function normalise(?string $raw): ?string
    {
        $local = self::local((string) $raw);

        return $local !== null && preg_match('/^0[789][01]\d{8}$/', $local) ? $local : null;
    }

    /** Why normalise() refused a number. */
    public static function problem(string $raw): string
    {
        $local = self::local($raw);

        return match (true) {
            $local === null => self::FOREIGN,
            strlen($local) < 11 => self::TOO_SHORT,
            strlen($local) > 11 => self::TOO_LONG,
            default => self::NOT_MOBILE,
        };
    }

    /**
     * Every number in a pasted list, once each.
     *
     * @return array{numbers: string[], invalid: string[], repeats: int}
     */
    public static function extract(string $text): array
    {
        $numbers = [];
        $invalid = [];
        $repeats = 0;

        foreach (preg_split('/[,;\t\r\n]+/', $text, -1, PREG_SPLIT_NO_EMPTY) as $part) {
            $part = trim($part);

            // "0803 123 4567" is one number, "08031234567 08021234567" is two.
            $pieces = self::normalise($part) ? [$part] : preg_split('/\s+(?=\+|0[789][01]\d|234)/', $part, -1, PREG_SPLIT_NO_EMPTY);

            foreach ($pieces as $piece) {
                $number = self::normalise($piece);

                match (true) {
                    $number === null => $invalid[] = mb_strimwidth($piece, 0, 40, '…'),
                    isset($numbers[$number]) => $repeats++,
                    default => $numbers[$number] = true,
                };
            }
        }

        return ['numbers' => array_map('strval', array_keys($numbers)), 'invalid' => $invalid, 'repeats' => $repeats];
    }

    /** Null when the number has another country's code. */
    private static function local(string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', $raw);
        $international = str_starts_with(ltrim($raw, " \t("), '+') || str_starts_with($digits, '00');
        $digits = $international ? ltrim($digits, '0') : $digits;

        if (str_starts_with($digits, '234') && ($international || strlen($digits) > 11)) {
            // People also write +234 (0) 803...
            return '0'.ltrim(substr($digits, 3), '0');
        }

        if ($international) {
            return null;
        }

        // Spreadsheets drop the leading zero.
        return preg_match('/^[789]\d{9}$/', $digits) ? "0{$digits}" : $digits;
    }
}
