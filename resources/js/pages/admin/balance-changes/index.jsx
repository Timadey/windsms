import Pagination from '@/components/pagination';
import { Card, CardContent } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { formatNaira } from '../../../lib/money.js';
import { formatWhen } from '../../../lib/when.js';

export default function BalanceChanges({ customer, changes }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Admin', href: '#' }, { title: 'Balance changes', href: '/admin/balance-changes' }]}>
            <Head title="Balance changes" />
            <div className="mx-auto w-full max-w-4xl space-y-4 p-4 sm:p-6">
                <p className="text-sm text-muted-foreground">
                    Every time an admin added to or deducted from a customer’s balance. Nothing here can be edited or deleted. To make a change, open the customer.
                </p>
                {customer && (
                    <p className="text-sm font-semibold wrap-anywhere">
                        Only {customer.name}. <Link href="/admin/balance-changes" className="text-primary underline">Show everyone</Link>
                    </p>
                )}
                <Card>
                    <CardContent>
                        {changes.data.length === 0 && <p className="text-sm text-muted-foreground">No balance has been changed.</p>}
                        <ul className="-my-4 divide-y text-sm">
                            {changes.data.map((change) => (
                                <li key={change.id} className="flex items-start justify-between gap-3 py-3.5">
                                    <span className="min-w-0 space-y-0.5 wrap-anywhere">
                                        <Link href={`/admin/customers/${change.user_id}`} className="block font-bold underline-offset-2 hover:underline">{change.user_name}</Link>
                                        <span className="block text-muted-foreground">{change.user_email}</span>
                                        <span className="block">{change.reason}</span>
                                        {change.note && <span className="block text-muted-foreground">Note: {change.note}</span>}
                                        <span className="block text-xs text-muted-foreground">
                                            {formatWhen(change.at)}, by {change.admin_email}{change.ip_address && ` from ${change.ip_address}`}
                                        </span>
                                    </span>
                                    <span className="shrink-0 text-right tabular-nums">
                                        <span className={change.amount_kobo > 0 ? 'block font-bold text-success' : 'block font-bold text-danger'}>
                                            {change.amount_kobo > 0 ? '+' : '−'}{formatNaira(Math.abs(change.amount_kobo))}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">Before {formatNaira(change.balance_before_kobo)}</span>
                                        <span className="block text-xs text-muted-foreground">After {formatNaira(change.balance_after_kobo)}</span>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>
                {changes.last_page > 1 && <Pagination links={changes.links} />}
            </div>
        </AppLayout>
    );
}
