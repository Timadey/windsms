<?php

namespace App\Support;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;

/**
 * Names of banks, networks and agencies, which a scammer would love to send
 * as. The list is in Admin Settings, so the real owner of one can be let in.
 */
class ProtectedNames
{
    public const DEFAULT = 'Access Bank, Citibank, Ecobank, FCMB, Fidelity, First Bank, FirstBank, Globus Bank, GTBank, GTB, GTCO, Guaranty Trust, '
        .'Heritage Bank, Jaiz Bank, Keystone Bank, Parallex, Polaris Bank, Providus, Stanbic, Standard Chartered, Sterling Bank, SunTrust, Taj Bank, UBA, Union Bank, '
        .'Unity Bank, Wema, Zenith, ALAT, FairMoney, Kuda, Moniepoint, OPay, PalmPay, VFD, Flutterwave, Interswitch, Paystack, Remita, Quickteller, '
        .'Mastercard, Visa, PayPal, 9mobile, Airtel, Glo, MTN, NCC, CBN, NDIC, NIBSS, BVN, NIMC, NIN, FIRS, LIRS, EFCC, ICPC, INEC, JAMB, WAEC, NECO, NDLEA, '
        .'Nigeria Police, Nigerian Army, FRSC, Nigeria Customs, Jumia, Konga, DHL, FedEx, Netflix, Facebook, Instagram, WhatsApp, Google, Microsoft, windsms';

    /** Words scammers put around a name. Without them the rest must not be a protected one. */
    private const PADDING = ['bank', 'banks', 'alert', 'alerts', 'nigeria', 'naija', 'nig', 'ng', 'info', 'help', 'support', 'care', 'online', 'secure', 'verify', 'otp', 'pay', 'promo', 'team', 'desk', 'sms', 'the', 'my'];

    /** Longer names are looked for anywhere; short ones would match ordinary words, such as UBA in Cuba. */
    private const LONG = 6;

    /** The protected name this one looks like, or null. */
    public static function match(string $name): ?string
    {
        $flat = self::flatten($name);
        $words = array_map(self::flatten(...), preg_split('/[\s]+|(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', $name, -1, PREG_SPLIT_NO_EMPTY));
        $spellings = [...self::withoutPadding($flat), ...$words];

        foreach (preg_split('/\s*[,\n]\s*/', AppSettings::get(AppSettingsEnum::PROTECTED_NAMES), -1, PREG_SPLIT_NO_EMPTY) as $protected) {
            $target = self::flatten($protected);

            if ($target !== '' && (in_array($target, $spellings, true) || (strlen($target) >= self::LONG && str_contains($flat, $target)))) {
                return trim($protected);
            }
        }

        return null;
    }

    /** One spelling for names that look alike on a phone: 0Pay, OPay and O Pay. */
    private static function flatten(string $name): string
    {
        return strtr(preg_replace('/[^a-z0-9]/', '', strtolower($name)), ['0' => 'o', '1' => 'l', 'i' => 'l', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '8' => 'b', '9' => 'g']);
    }

    /** @return string[] the name with one word after another taken off its ends */
    private static function withoutPadding(string $flat): array
    {
        $padding = implode('|', array_map(self::flatten(...), self::PADDING));
        $found = [];
        $left = [$flat];

        while ($left) {
            $name = array_pop($left);
            $found[$name] = $name;

            foreach (["/^(?:{$padding})/", "/(?:{$padding})$/"] as $end) {
                $shorter = preg_replace($end, '', $name);

                if ($shorter !== '' && ! isset($found[$shorter])) {
                    $left[] = $shorter;
                }
            }
        }

        return array_values($found);
    }
}
