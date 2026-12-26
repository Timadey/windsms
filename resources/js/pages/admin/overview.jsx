import { Stat, StatGrid, count, share } from '@/components/admin/stats.jsx';
import FilterChips from '@/components/phone/filter-chips.jsx';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, ChevronRight, CircleCheck, Info } from 'lucide-react';
import { formatNaira } from '../../lib/money.js';
import { formatTime, formatWhen } from '../../lib/when.js';

const periods = [
    ['today', 'Today'],
    ['7', '7 days'],
    ['30', '30 days'],
].map(([value, name]) => ({ value, name, href: `/admin/overview?period=${value}` }));

const routeNames = { promotional: 'Promo', corporate: 'Corporate' };

function Issue({ issue }) {
    const Icon = issue.email ? AlertTriangle : Info;
    const body = (
        <>
            <Icon className={cn('mt-0.5 size-5 shrink-0', issue.email ? 'text-danger' : 'text-warning')} />
            <span className="min-w-0 flex-1">
                <span className="block font-bold wrap-anywhere">
                    {issue.email && <span className="text-danger">Urgent: </span>}
                    {issue.title}
                </span>
                <span className="block text-sm text-muted-foreground wrap-anywhere">{issue.detail}</span>
            </span>
            {issue.url && <ChevronRight className="mt-0.5 size-5 shrink-0 text-muted-foreground" />}
        </>
    );
    const box = 'flex min-h-11 items-start gap-3 py-3';

    return <li>{issue.url ? <Link href={issue.url} className={box}>{body}</Link> : <div className={box}>{body}</div>}</li>;
}

function Attention({ issues }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Needs attention</CardTitle>
            </CardHeader>
            <CardContent>
                {issues.length === 0 ? (
                    <p className="flex items-center gap-2 text-sm">
                        <CircleCheck className="size-5 text-success" /> Nothing needs you right now.
                    </p>
                ) : (
                    <ul className="-my-3 divide-y">{issues.map((issue) => <Issue key={issue.key} issue={issue} />)}</ul>
                )}
            </CardContent>
        </Card>
    );
}

function People({ title, description, people, empty, detail }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent>
                {people.length === 0 && <p className="text-sm text-muted-foreground">{empty}</p>}
                <ul className="-my-2 divide-y">
                    {people.map((person) => (
                        <li key={person.id}>
                            <Link href={`/admin/customers/${person.id}`} className="flex min-h-11 items-center justify-between gap-3 py-2 text-sm">
                                <span className="min-w-0">
                                    <span className="block font-bold wrap-anywhere">{person.name}</span>
                                    <span className="block text-muted-foreground">{detail(person)}</span>
                                </span>
                                <span className="shrink-0 font-bold tabular-nums">{formatNaira(person.spent_kobo)}</span>
                            </Link>
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}

export default function Overview({ period, issues, balances, quiet, money, messages, routes, reasons, customers, biggest, at }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Admin', href: '#' }, { title: 'Overview', href: '/admin/overview' }]}>
            <Head title="Overview" />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-6">
                <Attention issues={issues} />

                <div className="-mx-4 flex flex-wrap items-center justify-between gap-2 overflow-hidden px-4 sm:mx-0 sm:px-0">
                    <FilterChips label="Period" items={periods} current={period} />
                    <p className="text-xs text-muted-foreground">Figures from {formatTime(at)}</p>
                </div>

                <StatGrid title="Money">
                    <Stat label="Top ups" value={formatNaira(money.top_ups_kobo)} note={`${count(money.top_ups)} ${money.top_ups === 1 ? 'payment' : 'payments'}, without fees`} />
                    <Stat label="Message sales" value={formatNaira(money.sales_kobo)} note="After refunds" />
                    <Stat
                        label="Supplier cost"
                        value={formatNaira(money.cost_kobo)}
                        note={money.guessed_cost_kobo > 0 ? `${formatNaira(money.guessed_cost_kobo)} of it estimated from your SMS Pricing` : 'As charged by suppliers'}
                    />
                    <Stat
                        label="Profit"
                        value={formatNaira(money.profit_kobo)}
                        note={`${share(money.profit_kobo, money.sales_kobo)} of sales, before Paystack fees and server costs`}
                    />
                    <Stat
                        className="col-span-2"
                        label="Customer money you are holding"
                        value={formatNaira(money.wallets_kobo)}
                        note={`In all wallets right now, ${formatNaira(money.held_kobo)} of it set aside for messages on their way. You owe this as messages, so it is not profit.`}
                    />
                    {balances.map((row) => (
                        <Stat
                            key={row.supplier}
                            label={`${row.supplier} balance`}
                            value={row.balance === null ? 'Unknown' : row.balance.toLocaleString('en-NG', { maximumFractionDigits: 2 })}
                            note={`As they show it. Checked ${formatWhen(row.at)}`}
                        />
                    ))}
                </StatGrid>

                <StatGrid title="Messages">
                    <Stat label="Sent to suppliers" value={count(messages.total)} note={messages.waiting ? `${count(messages.waiting)} still waiting for an answer` : null} />
                    <Stat label="Delivered" value={count(messages.delivered)} note={`${share(messages.delivered, messages.total)} of messages`} />
                    <Stat
                        label="Not delivered"
                        value={count(messages.failed + messages.undelivered)}
                        note={`${count(messages.failed)} not accepted, ${count(messages.undelivered)} did not reach the phone`}
                    />
                    <Stat label="Refunded" value={formatNaira(messages.refunded_kobo)} note={messages.unconfirmed ? `${count(messages.unconfirmed)} never confirmed by the network` : null} />
                </StatGrid>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>By route and supplier</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {routes.length === 0 ? (
                                <p className="text-sm text-muted-foreground">Nothing was sent in this time.</p>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="px-0">Route</TableHead>
                                            <TableHead className="px-2 text-right">Sent</TableHead>
                                            <TableHead className="px-2 text-right">Delivered</TableHead>
                                            <TableHead className="px-0 text-right">Failed</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {routes.map((row) => (
                                            <TableRow key={row.route + row.supplier} className="tabular-nums">
                                                <TableCell className="px-0">
                                                    <span className="block font-bold">{routeNames[row.route]}</span>
                                                    <span className="block text-xs text-muted-foreground">{row.supplier}</span>
                                                </TableCell>
                                                <TableCell className="px-2 text-right">{count(row.total)}</TableCell>
                                                <TableCell className="px-2 text-right">{share(row.delivered, row.total)}</TableCell>
                                                <TableCell className="px-0 text-right">{share(row.failed + row.undelivered, row.total)}</TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Why messages failed</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {reasons.length === 0 && <p className="text-sm text-muted-foreground">No failed messages in this time.</p>}
                            <ul className="-my-2.5 divide-y text-sm">
                                {reasons.map((row) => (
                                    <li key={row.reason} className="flex justify-between gap-3 py-2.5">
                                        <span>{row.reason}</span>
                                        <span className="font-bold tabular-nums">{count(row.total)}</span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                </div>

                <StatGrid title="Customers">
                    <Stat label="Sending" value={count(customers.active)} note="Sent at least one message" />
                    <Stat label="New sign ups" value={count(customers.new)} />
                    <Stat label="New and topped up" value={count(customers.topped_up)} note={`${share(customers.topped_up, customers.new)} of new sign ups`} />
                    <Stat label="New and sent a message" value={count(customers.sent)} note={`${share(customers.sent, customers.new)} of new sign ups`} />
                </StatGrid>

                <div className="grid gap-6 lg:grid-cols-2">
                    <People
                        title="Biggest customers"
                        description="By what they spent on messages in this time."
                        people={biggest}
                        empty="Nobody sent anything in this time."
                        detail={(person) => `${count(person.messages)} ${person.messages === 1 ? 'message' : 'messages'}`}
                    />
                    <People
                        title="Gone quiet"
                        description="Good customers who have sent nothing for 14 days, with what they spent in the 90 days before now."
                        people={quiet}
                        empty="No one has gone quiet."
                        detail={(person) => `Last sent ${formatWhen(person.last_at)}`}
                    />
                </div>
            </div>
        </AppLayout>
    );
}
