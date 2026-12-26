import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { Hourglass, MessageSquare, Wallet } from 'lucide-react';
import BillingStat from '../../components/billing/billing-stats.jsx';
import WalletHistory from '../../components/billing/wallet-history.jsx';
import WalletTopUp from '../../components/billing/wallet-top-up.jsx';
import { formatNaira } from '../../lib/money.js';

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

            <div className="space-y-6 p-6">
                <div>
                    <h1 className="text-3xl font-bold">Wallet</h1>
                    <p className="mt-1 text-gray-500">
                        Top up in Naira and pay per SMS page you send.
                    </p>
                </div>

                <div className="grid gap-6 md:grid-cols-3">
                    <BillingStat
                        title="Available balance"
                        value={formatNaira(balanceKobo)}
                        description="Ready to spend"
                        icon={Wallet}
                    />
                    <BillingStat
                        title="On hold"
                        value={formatNaira(heldKobo)}
                        description="For messages awaiting a delivery report. Undelivered ones are refunded."
                        icon={Hourglass}
                    />
                    <BillingStat
                        title="Promotional SMS"
                        value={price(prices.promotional)}
                        description={`Per page. Corporate: ${price(prices.corporate)}`}
                        icon={MessageSquare}
                    />
                </div>

                <div className="grid items-start gap-6 *:min-w-0 lg:grid-cols-[1fr_2fr]">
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
                                                    <span className="block text-xs text-gray-500">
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
