<?php

namespace App\Support\Api;

/** Makes a request or answer safe to keep in the request log. */
class Masker
{
    private const LONGEST_LIST = 20;

    private const LONGEST_BODY = 20_000;

    /** Phone numbers become +234803***4567, and keys and secrets disappear. */
    public static function text(string $text): string
    {
        $text = preg_replace('/\b(wsk_(?:live|test)_|whsec_)[A-Za-z0-9+\/=]+/', '$1***', $text);

        return preg_replace_callback('/(?<![\w])\+?\d[\d ()\-]{6,18}\d(?!\w)/', function (array $match) {
            $digits = preg_replace('/\D/', '', $match[0]);

            return strlen($digits) < 7 ? $match[0] : (str_starts_with(trim($match[0]), '+') ? '+' : '').substr($digits, 0, max(0, strlen($digits) - 7)).'***'.substr($digits, -4);
        }, $text);
    }

    public static function json(string $body): ?string
    {
        if ($body === '') {
            return null;
        }

        $data = json_decode($body, true);

        if (! is_array($data)) {
            return mb_substr(self::text(mb_scrub($body, 'UTF-8')), 0, self::LONGEST_BODY);
        }

        return mb_strcut(str_replace('\u0000', '', json_encode(self::walk($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), 0, self::LONGEST_BODY);
    }

    private static function walk(array $data): array
    {
        $extra = array_is_list($data) ? count($data) - self::LONGEST_LIST : 0;

        if ($extra > 0) {
            $data = array_slice($data, 0, self::LONGEST_LIST);
            $data[] = "… and {$extra} more";
        }

        $masked = [];

        foreach ($data as $name => $value) {
            $masked[is_string($name) ? self::text($name) : $name] = match (true) {
                is_array($value) => self::walk($value),
                is_string($value) => self::isPlain($name) ? $value : self::text($value),
                is_int($value) && $value > 999_999_999 => self::text((string) $value),
                default => $value,
            };
        }

        return $masked;
    }

    /** Ids and times hold long runs of digits that are not phone numbers. */
    private static function isPlain(int|string $name): bool
    {
        return is_string($name) && (in_array($name, ['id', 'send_id', 'request_id', 'next_cursor'], true) || str_ends_with($name, '_at') || $name === 'scheduled_for');
    }
}
