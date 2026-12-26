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
