<?php

namespace App\Services\Wallet;

/**
 * Paystack takes its fee out of what the customer pays, so we charge enough
 * for the whole top-up to be left over. The rate is in config/services.php;
 * resources/js/lib/paystack-fee.js does the same sum for the form.
 */
class PaystackFee
{
    /** What to charge so that $kobo is left after Paystack's fee. */
    public static function totalFor(int $kobo): int
    {
        $rate = self::rate();
        $total = self::beforePercentage($kobo, $rate['basis_points']);

        // Paystack adds the flat part based on the amount it charges.
        if ($total >= $rate['flat_from_kobo']) {
            $total = self::beforePercentage($kobo + $rate['flat_kobo'], $rate['basis_points']);
        }

        return min($total, $kobo + $rate['cap_kobo']);
    }

    public static function on(int $kobo): int
    {
        return self::totalFor($kobo) - $kobo;
    }

    /** @return array{basis_points: int, flat_kobo: int, flat_from_kobo: int, cap_kobo: int} */
    public static function rate(): array
    {
        return config('services.paystack.fee');
    }

    private static function beforePercentage(int $kobo, int $basisPoints): int
    {
        $rest = 10_000 - $basisPoints;

        return intdiv($kobo * 10_000 + $rest - 1, $rest);
    }
}
