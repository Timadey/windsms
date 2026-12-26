// The same sum as app/Services/Wallet/PaystackFee.php, which has the last word.
export function paystackFee(kobo, rate) {
    if (kobo <= 0) return 0;

    const beforePercentage = (amount) =>
        Math.ceil((amount * 10000) / (10000 - rate.basis_points));

    let total = beforePercentage(kobo);
    if (total >= rate.flat_from_kobo) total = beforePercentage(kobo + rate.flat_kobo);

    return Math.min(total - kobo, rate.cap_kobo);
}
