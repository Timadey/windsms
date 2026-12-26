import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { formatNaira } from '../../../lib/money.js';

const states = {
    open: { label: 'Needs a response', className: 'bg-warning-bg text-warning' },
    won: { label: 'You won', className: 'bg-success-bg text-success' },
    lost: { label: 'You lost', className: 'bg-danger-bg text-danger' },
    closed: { label: 'Closed, check Paystack', className: 'bg-muted text-muted-foreground' },
};

const when = (date) => new Date(date).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Africa/Lagos' });

function unfreeze(customer) {
    const owed = customer.disputes.reduce((sum, d) => sum + d.owed_kobo, 0);
    const warning = owed && customer.wallet_balance_kobo
        ? `\n\nThe bank returned ${formatNaira(owed)} to them that you have not taken back, and they can spend the ${formatNaira(customer.wallet_balance_kobo)} still in their wallet.`
        : customer.disputes.some((d) => d.state === 'open')
          ? '\n\nA dispute is still open, so the bank may yet take the money back.'
          : '';

    if (confirm(`Let ${customer.name} send and top up again?${warning}`)) {
        router.post(`/admin/disputes/customers/${customer.id}/unfreeze`, {}, { preserveScroll: true });
    }
}

function recover(customer, dispute, kobo) {
    if (confirm(`Take ${formatNaira(kobo)} out of ${customer.name}'s wallet? They will see it in their wallet history.`)) {
        router.post(`/admin/disputes/${dispute.id}/recover`, {}, { preserveScroll: true });
    }
}

/** For a lost dispute: what came out of the wallet, and what still can. */
function Recovery({ customer, dispute }) {
    const available = Math.min(dispute.owed_kobo, customer.wallet_balance_kobo);

    return (
        <>
            {dispute.recovered_kobo > 0 && (
                <p className="text-success tabular-nums">{formatNaira(dispute.recovered_kobo)} taken out of their wallet</p>
            )}
            {dispute.owed_kobo > 0 && available === 0 && (
                <p className="text-muted-foreground tabular-nums">
                    {formatNaira(dispute.owed_kobo)} already spent, so there is nothing to take back
                </p>
            )}
            {available > 0 && (
                <Button size="sm" variant="outline" className="mt-2" onClick={() => recover(customer, dispute, available)}>
                    Take back {formatNaira(available)}
                </Button>
            )}
        </>
    );
}

export default function Disputes({ customers }) {
    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Admin', href: '#' },
                { title: 'Payment disputes', href: '/admin/disputes' },
            ]}
        >
            <Head title="Payment disputes" />
            <div className="mx-auto w-full max-w-4xl space-y-4 p-4 sm:space-y-6 sm:p-6">
                <p className="text-sm text-muted-foreground">
                    When a customer asks their bank to take back a top up, they are frozen: no sending, no new campaigns
                    and no top ups. Respond in the Paystack dashboard within 16 hours, or it counts as accepted.
                </p>

                {customers.data.length === 0 && (
                    <Card>
                        <CardContent className="text-sm text-muted-foreground">No payment has been disputed.</CardContent>
                    </Card>
                )}

                {customers.data.map((customer) => (
                    <Card key={customer.id}>
                        <CardHeader>
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="min-w-0 space-y-1.5">
                                    <CardTitle className="wrap-anywhere">{customer.name}</CardTitle>
                                    <CardDescription className="wrap-anywhere">
                                        {customer.email}
                                        <br />
                                        Wallet: {formatNaira(customer.wallet_balance_kobo)}
                                        {customer.frozen_at && ` · frozen since ${when(customer.frozen_at)}`}
                                    </CardDescription>
                                </div>
                                {customer.frozen_at ? (
                                    <Button onClick={() => unfreeze(customer)}>Unfreeze</Button>
                                ) : (
                                    <Badge variant="outline">Not frozen</Badge>
                                )}
                            </div>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y text-sm">
                                {customer.disputes.map((dispute) => (
                                    <li key={dispute.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <div>
                                            <p className="font-medium tabular-nums">
                                                {formatNaira(dispute.amount_kobo)}{' '}
                                                <span className="font-normal text-muted-foreground">
                                                    {dispute.reference}, paid {when(dispute.paid_at)}
                                                </span>
                                            </p>
                                            {dispute.state === 'open' && dispute.due_at && (
                                                <p className="text-warning">Respond by {when(dispute.due_at)}</p>
                                            )}
                                            <Recovery customer={customer} dispute={dispute} />
                                        </div>
                                        <Badge className={states[dispute.state].className}>{states[dispute.state].label}</Badge>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                ))}

                <Pagination links={customers.links} />
            </div>
        </AppLayout>
    );
}
