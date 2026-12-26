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
    lost: { label: 'Money taken back', className: 'bg-danger-bg text-danger' },
};

const when = (date) => new Date(date).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Africa/Lagos' });

function unfreeze(customer) {
    const lost = customer.disputes.filter((d) => d.state === 'lost').reduce((sum, d) => sum + d.amount_kobo, 0);
    const warning = lost
        ? `\n\nThe bank has taken back ${formatNaira(lost)}, but their wallet still has ${formatNaira(customer.wallet_balance_kobo)} they can spend.`
        : customer.disputes.some((d) => d.state === 'open')
          ? '\n\nA dispute is still open, so the bank may yet take the money back.'
          : '';

    if (confirm(`Let ${customer.name} send and top up again?${warning}`)) {
        router.post(`/admin/disputes/customers/${customer.id}/unfreeze`, {}, { preserveScroll: true });
    }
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
