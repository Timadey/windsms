import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import BalanceCard from '../../components/billing/balance-card.jsx';
import LowBalanceAlert from '../../components/billing/billing-alert.jsx';
import WalletHistory from '../../components/billing/wallet-history.jsx';
import WalletTopUp from '../../components/billing/wallet-top-up.jsx';
import { formatNaira, LOW_BALANCE_KOBO } from '../../lib/money.js';

export default function BillingIndex({
    balanceKobo,
    heldKobo,
    prices,
    minimumKobo,
    entries,
    openPayments,
}) {
    const breadcrumbs = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Wallet', href: '/billing' },
    ];
    const price = (kobo) => (kobo ? formatNaira(kobo) : 'Not set');

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Wallet" />

            <div className="space-y-4 p-4 sm:space-y-6 sm:p-6">
                <div>
                    <h1 className="text-3xl font-bold">Wallet</h1>
                    <p className="mt-1 text-muted-foreground">
                        Top up in Naira and pay per SMS page you send.
                    </p>
                </div>

                <div className="grid gap-4 sm:gap-6 lg:grid-cols-[2fr_1fr]">
                    <BalanceCard balanceKobo={balanceKobo} heldKobo={heldKobo} />
                    <section className="rounded-2xl border bg-card p-4 sm:p-6">
                        <h2 className="text-lg font-bold">Price per SMS page</h2>
                        <dl className="mt-3 grid grid-cols-[1fr_auto] gap-y-2 text-sm">
                            <dt className="text-muted-foreground">Promotional</dt>
                            <dd className="font-bold tabular-nums">{price(prices.promotional)}</dd>
                            <dt className="text-muted-foreground">Corporate</dt>
                            <dd className="font-bold tabular-nums">{price(prices.corporate)}</dd>
                        </dl>
                        <p className="mt-3 text-xs text-muted-foreground">
                            Undelivered messages are refunded.
                        </p>
                    </section>
                </div>

                {balanceKobo < LOW_BALANCE_KOBO && (
                    <LowBalanceAlert
                        title={balanceKobo > 0 ? 'Running low' : 'Your wallet is empty'}
                        message="Top up below to keep your messages going out."
                    />
                )}

                <div className="grid items-start gap-4 *:min-w-0 sm:gap-6 lg:grid-cols-[1fr_2fr]">
                    <div className="space-y-6">
                        <WalletTopUp minimumKobo={minimumKobo} prices={prices} />
                        {openPayments.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Unfinished payments</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <ul className="space-y-3 text-sm">
                                        {openPayments.map((payment) => (
                                            <li key={payment.id} className="flex items-center justify-between gap-3">
                                                <span>
                                                    {formatNaira(payment.amount_kobo)}
                                                    <span className="block text-xs text-muted-foreground">
                                                        {payment.reference}
                                                    </span>
                                                </span>
                                                <Badge variant="outline">{payment.status}</Badge>
                                            </li>
                                        ))}
                                    </ul>
                                </CardContent>
                            </Card>
                        )}
                    </div>
                    <WalletHistory entries={entries} />
                </div>
            </div>
        </AppLayout>
    );
}
