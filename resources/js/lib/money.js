// Money is always whole kobo; convert only at the edges.
export function formatNaira(kobo) {
    return `₦${(Number(kobo) / 100).toLocaleString('en-NG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

export function nairaToKobo(naira) {
    return Math.round((parseFloat(naira) || 0) * 100);
}

// Below this the dashboard and wallet suggest a top-up.
export const LOW_BALANCE_KOBO = 1000_00;
