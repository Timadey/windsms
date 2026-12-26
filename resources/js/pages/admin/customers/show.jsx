import ChangeBalance from '@/components/admin/change-balance.jsx';
import { Stat, StatGrid, count, share } from '@/components/admin/stats.jsx';
import Chip from '@/components/phone/chip.jsx';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Head, Link, router } from '@inertiajs/react';
import { formatNaira } from '../../../lib/money.js';
import { formatWhen } from '../../../lib/when.js';

const stages = {
    sending: ['blue', 'Sending'],
    done: ['green', 'Sent'],
    failed: ['red', 'Failed'],
    scheduled: ['grey', 'Scheduled'],
    repeats: ['grey', 'Repeats'],
    paused: ['amber', 'Paused'],
};
const payments = {
    completed: ['green', 'Paid'],
    pending: ['amber', 'Not finished'],
    abandoned: ['grey', 'Left unfinished'],
    failed: ['red', 'Failed'],
    refunded: ['grey', 'Refunded'],
};
const senders = { approved: ['green', 'Approved'], pending: ['amber', 'Waiting'], rejected: ['red', 'Rejected'] };

const State = ({ of, value }) => {
    const [tone, name] = of[value] ?? ['grey', value];

    return <Chip tone={tone}>{name}</Chip>;
};

function Section({ title, description, items, empty, children }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                {description && <CardDescription>{description}</CardDescription>}
            </CardHeader>
            <CardContent>
                {items.length === 0 && <p className="text-sm text-muted-foreground">{empty}</p>}
                <ul className="-my-3 divide-y text-sm">
                    {items.map((item) => (
                        <li key={item.id} className="flex items-start justify-between gap-3 py-3">{children(item)}</li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}

const Main = ({ title, children }) => (
    <span className="min-w-0">
        <span className="block font-bold wrap-anywhere">{title}</span>
        <span className="block text-muted-foreground wrap-anywhere">{children}</span>
    </span>
);

function ApiAccess({ customer, api }) {
    const keep = { preserveScroll: true };
    const change = (data) => router.patch(`/admin/customers/${customer.id}/api`, data, keep);
    const revoke = (key) => {
        if (confirm(`Revoke "${key.name}"? Anything using it stops working at once.`)) {
            router.delete(`/admin/customers/${customer.id}/api-keys/${key.id}`, keep);
        }
    };
    const toggle = () => {
        if (!api.enabled || confirm('Switch off the API for this customer? Their messages waiting to go out are refunded.')) {
            change({ enabled: !api.enabled });
        }
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    API {!api.enabled && <Chip tone="red">Off</Chip>}
                </CardTitle>
                <CardDescription>{count(api.requests_today)} {api.requests_today === 1 ? 'request' : 'requests'} today.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {api.keys.length === 0 && <p className="text-sm text-muted-foreground">No keys.</p>}
                <ul className="divide-y text-sm">
                    {api.keys.map((key) => (
                        <li key={key.id} className="flex items-center justify-between gap-3 py-3 first:pt-0">
                            <Main title={key.name}>
                                <span className="font-mono text-xs">{key.label}</span>
                                <span className="block">{key.last_used_at ? `Used ${formatWhen(key.last_used_at)}` : 'Never used'}</span>
                            </Main>
                            <Button variant="outline" size="sm" onClick={() => revoke(key)}>Revoke</Button>
                        </li>
                    ))}
                </ul>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" onClick={toggle}>{api.enabled ? 'Switch the API off' : 'Switch the API on'}</Button>
                    <Button variant="outline" size="sm" onClick={() => change({ limit_lifted: !api.limit_lifted })}>
                        {api.limit_lifted ? 'Bring back the new account limit' : 'Lift the new account limit'}
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

export default function Customer({ customer, totals, senderIds, campaigns, payments: paid, wallet, api, balanceChange }) {
    const details = [
        ['Email', `${customer.email}${customer.verified ? '' : ' (not confirmed)'}`],
        ['Phone', customer.phone ?? 'Not given'],
        ['Joined', formatWhen(customer.joined_at)],
        ['Contacts', count(customer.contacts)],
        ['Two-step sign in', customer.two_factor ? 'On' : 'Off'],
    ];

    return (
        <AppLayout breadcrumbs={[{ title: 'Customers', href: '/admin/customers' }, { title: customer.name, href: `/admin/customers/${customer.id}` }]}>
            <Head title={customer.name} />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <div className="space-y-1">
                    <h1 className="flex flex-wrap items-center gap-2 font-display text-2xl font-bold">
                        <span className="wrap-anywhere">{customer.name}</span>
                        {customer.frozen_at && <Chip tone="red">Frozen</Chip>}
                        {customer.is_admin && <Chip>Admin</Chip>}
                    </h1>
                    {customer.business_name && <p className="text-muted-foreground wrap-anywhere">{customer.business_name}</p>}
                </div>

                {(customer.frozen_at || customer.disputes > 0) && (
                    <Link href="/admin/disputes" className="block rounded-xl bg-warning-bg px-4 py-3 text-sm font-semibold text-warning">
                        {customer.frozen_at ? `Frozen since ${formatWhen(customer.frozen_at)}: cannot send or top up. ` : ''}
                        {customer.disputes} payment {customer.disputes === 1 ? 'dispute' : 'disputes'}. <span className="underline">See disputes</span>
                    </Link>
                )}

                <StatGrid title="So far">
                    <Stat label="Wallet" value={formatNaira(customer.wallet_balance_kobo)} note={customer.wallet_held_kobo ? `And ${formatNaira(customer.wallet_held_kobo)} set aside for messages on their way` : null} />
                    <Stat label="Topped up" value={formatNaira(totals.topped_up_kobo)} />
                    <Stat label="Spent" value={formatNaira(totals.spent_kobo)} note={`${formatNaira(totals.refunded_kobo)} refunded`} />
                    <Stat label="Messages" value={count(totals.messages)} note={`${share(totals.delivered, totals.messages)} delivered, ${count(totals.failed)} failed`} />
                </StatGrid>

                <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                    {balanceChange ? (
                        <ChangeBalance customer={customer} maxKobo={balanceChange.max_kobo} />
                    ) : (
                        <p className="text-sm text-muted-foreground">This is you. Another admin has to change your balance.</p>
                    )}
                    <Link href={`/admin/balance-changes?customer=${customer.id}`} className="text-sm font-semibold text-primary underline">Past balance changes</Link>
                </div>

                <div className="grid items-start gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Details</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <dl className="-my-2.5 divide-y text-sm">
                                {details.map(([name, value]) => (
                                    <div key={name} className="flex justify-between gap-4 py-2.5">
                                        <dt className="text-muted-foreground">{name}</dt>
                                        <dd className="text-right font-semibold wrap-anywhere">{value}</dd>
                                    </div>
                                ))}
                            </dl>
                        </CardContent>
                    </Card>

                    <Section title="Sender IDs" items={senderIds} empty="None requested.">
                        {(sender) => (
                            <>
                                <Main title={sender.sender_id}>{sender.corporate ? 'Promo and Corporate' : 'Promo only'}</Main>
                                <State of={senders} value={sender.status} />
                            </>
                        )}
                    </Section>

                    <ApiAccess customer={customer} api={api} />

                    <Section title="Campaigns" description="The latest 10." items={campaigns} empty="No campaigns yet.">
                        {(campaign) => (
                            <>
                                <Main title={campaign.name}>
                                    {formatWhen(campaign.at)}, {count(campaign.total_recipients)} {campaign.total_recipients === 1 ? 'person' : 'people'},{' '}
                                    {campaign.route === 'corporate' ? 'Corporate' : 'Promo'}
                                    <span className="block">
                                        {count(campaign.delivered_count ?? 0)} delivered, {count(campaign.failed_count)} failed, {formatNaira(campaign.cost_kobo ?? 0)}
                                    </span>
                                </Main>
                                <State of={stages} value={campaign.stage} />
                            </>
                        )}
                    </Section>

                    <Section title="Payments" description="The latest 10." items={paid} empty="No payments yet.">
                        {(payment) => (
                            <>
                                <Main title={formatNaira(payment.amount_kobo)}>
                                    {formatWhen(payment.at)}
                                    {payment.paid_with ? `, ${payment.paid_with}` : ''}
                                    <span className="block">{payment.reference}</span>
                                </Main>
                                <State of={payments} value={payment.status} />
                            </>
                        )}
                    </Section>

                    <Section title="Wallet history" description="The latest 15." items={wallet} empty="Nothing yet.">
                        {(entry) => (
                            <>
                                <Main title={entry.type === 'adjustment' ? (entry.amount_kobo > 0 ? 'Credited by admin' : 'Debited by admin') : entry.description}>
                                    {entry.type === 'adjustment' && <span className="block">{entry.description}</span>}
                                    {formatWhen(entry.at)}
                                </Main>
                                <span className="shrink-0 text-right tabular-nums">
                                    <span className="block font-bold">{entry.amount_kobo > 0 ? '+' : '−'}{formatNaira(Math.abs(entry.amount_kobo))}</span>
                                    <span className="block text-muted-foreground">{formatNaira(entry.balance_after_kobo)}</span>
                                </span>
                            </>
                        )}
                    </Section>
                </div>
            </div>
        </AppLayout>
    );
}
