import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { Coins, Wallet } from 'lucide-react';
import BillingStat from '../../components/billing/billing-stats.jsx';
import CreditPurchase from '../../components/billing/credit-purchase.jsx';
import { TransactionHistory } from '../../components/billing/transaction-history.jsx';

export default function BillingIndex({
    creditBalance,
    creditBands,
    minimumPurchase,
    transactions,
}) {
    const breadcrumbs = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Billing', href: '/billing' },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Billing" />

            <div className="space-y-8 p-6">
                {/* Page Header */}
                <div className="flex items-start justify-between">
                    <div>
                        <h1 className="text-3xl font-bold">Billing</h1>
                        <p className="mt-1 text-gray-500">
                            Buy SMS credits and manage your payments
                        </p>
                    </div>
                    <div className="flex items-center gap-2 rounded-lg bg-blue-50 px-4 py-2">
                        <Wallet className="h-5 w-5 text-blue-600" />
                        <span className="text-sm text-gray-600">Balance:</span>
                        <span className="text-lg font-bold">
                            {Number(creditBalance).toLocaleString()}{' '}
                            credits
                        </span>
                    </div>
                </div>

                {/* Balance Stats */}
                <div className="grid gap-6 md:grid-cols-2">
                    <BillingStat
                        title="Credit Balance"
                        value={`${Number(creditBalance).toLocaleString()} credits`}
                        description="Available SMS credits to spend"
                        icon={Wallet}
                    />
                    <BillingStat
                        title="Price per Credit"
                        value={
                            creditBands?.length
                                ? `₦${Number(creditBands[0].price_per_unit).toFixed(2)}`
                                : '—'
                        }
                        description="Starting price for credit purchases"
                        icon={Coins}
                    />
                </div>

                <div className="grid gap-8 lg:grid-cols-2">
                    {/* Credit Purchase */}
                    <CreditPurchase
                        bands={creditBands}
                        minimumPurchase={minimumPurchase}
                    />

                    {/* Recent Transactions */}
                    {transactions && (
                        <TransactionHistory
                            transactions={transactions}
                        />
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
