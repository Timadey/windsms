import { Link } from '@inertiajs/react';
import { formatNaira } from '../../lib/money.js';
import BrandIcon from '../brand-icon.jsx';

/** The one solid blue card: what the user can spend right now. */
export default function BalanceCard({ balanceKobo, heldKobo = 0, topUpUrl }) {
    return (
        <section className="rounded-[20px] bg-breeze p-5 text-white sm:p-6">
            <h2 className="flex items-center gap-2 font-sans text-sm font-semibold tracking-normal">
                <BrandIcon name="wallet" />
                Wallet balance
            </h2>
            <p className="mt-2 font-display text-4xl font-extrabold tracking-tight break-words tabular-nums">
                {formatNaira(balanceKobo)}
            </p>
            <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm">
                    {heldKobo > 0
                        ? `${formatNaira(heldKobo)} on hold for messages awaiting a delivery report`
                        : 'Ready to spend'}
                </p>
                {topUpUrl && (
                    <Link
                        href={topUpUrl}
                        className="inline-flex h-11 items-center gap-2 rounded-xl bg-white px-4 text-sm font-bold text-breeze outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-breeze"
                    >
                        <BrandIcon name="top-up" />
                        Top up
                    </Link>
                )}
            </div>
        </section>
    );
}
