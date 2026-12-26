<?php

namespace App\Services\Sms;

/**
 * SMS page counting. Networks bill by encoding: 160 characters (153 per page
 * once split) in the GSM alphabet, or 70 (67) if any other character is used.
 */
class SmsText
{
    /** The longest message we accept. */
    public const MAX_PAGES = 3;

    private const GSM = '/^[@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,\-.\/0-9:;<=>?¡A-ZÄÖÑÜ§¿a-zäöñüà^{}\\\\\[~\]|€]*$/u';

    public static function isGsm(string $text): bool
    {
        return (bool) preg_match(self::GSM, $text);
    }

    /** Characters from the GSM extension table take two places. */
    public static function gsmLength(string $text): int
    {
        return mb_strlen($text) + preg_match_all('/[\^{}\\\\\[~\]|€]/u', $text);
    }

    public static function unicodeLength(string $text): int
    {
        return intdiv(strlen(mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')), 2);
    }

    public static function pages(string $text): int
    {
        return self::isGsm($text)
            ? self::pagesForLength(self::gsmLength($text), true)
            : self::pagesForLength(self::unicodeLength($text), false);
    }

    public static function pagesForLength(int $length, bool $gsm): int
    {
        [$single, $split] = $gsm ? [160, 153] : [70, 67];

        return $length <= $single ? 1 : (int) ceil($length / $split);
    }
}
