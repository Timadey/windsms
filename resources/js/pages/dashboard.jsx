import BrandIcon from '@/components/brand-icon';
import CampaignList from '@/components/campaign-list';
import NoCampaigns from '@/components/no-campaigns';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import {
    create as createCampaign,
    index as campaignIndex,
} from '@/routes/campaigns/index';
import { index as subscriberIndex } from '@/routes/subscribers/index';
import { index as tagIndex } from '@/routes/tags/index';
import { Head, Link } from '@inertiajs/react';
import {
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import BalanceCard from '../components/billing/balance-card.jsx';
import LowBalanceAlert from '../components/billing/billing-alert.jsx';
import { LOW_BALANCE_KOBO } from '../lib/money.js';
import { index as billingIndex } from '../routes/billing/index.ts';

const breadcrumbs = [{ title: 'Dashboard', href: '/dashboard' }];
const count = (value) => Number(value ?? 0).toLocaleString();

export default function Dashboard({
    stats,
    recentCampaigns,
    messageTrends,
    balanceKobo,
}) {
    const figures = [
        ['Messages sent', stats.total_sent],
        ['Delivered', stats.total_delivered],
        ['Failed', stats.total_failed],
        ['Subscribers', stats.total_subscribers],
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />

            <div className="mx-auto w-full max-w-6xl space-y-4 p-4 sm:space-y-6 sm:p-6">
                <h1 className="text-2xl font-extrabold sm:text-3xl">
                    Welcome back
                </h1>

                <div className="grid gap-4 *:min-w-0 sm:gap-6 lg:grid-cols-2">
                    <BalanceCard
                        balanceKobo={balanceKobo}
                        topUpUrl={billingIndex().url}
                    />

                    <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border bg-border">
                        {figures.map(([label, value]) => (
                            <div key={label} className="bg-card p-4">
                                <dt className="text-sm text-muted-foreground">
                                    {label}
                                </dt>
                                <dd className="mt-1 font-display text-2xl font-bold tracking-tight tabular-nums">
                                    {count(value)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </div>

                <div className="grid gap-2 sm:flex">
                    <Button asChild>
                        <Link href={createCampaign().url}>
                            <BrandIcon name="send" />
                            New campaign
                        </Link>
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={subscriberIndex().url}>
                            <BrandIcon name="contacts" />
                            Import subscribers
                        </Link>
                    </Button>
                    <Button asChild variant="outline" className="hidden sm:flex">
                        <Link href={tagIndex().url}>Manage tags</Link>
                    </Button>
                </div>

                {balanceKobo < LOW_BALANCE_KOBO && (
                    <LowBalanceAlert
                        title={
                            balanceKobo > 0
                                ? 'Running low'
                                : 'Your wallet is empty'
                        }
                        message={
                            balanceKobo > 0
                                ? 'Top up soon so your next campaign can go out.'
                                : 'Top up in Naira to start sending messages.'
                        }
                        actionText="Top up wallet"
                        actionUrl={billingIndex().url}
                    />
                )}

                <section className="overflow-hidden rounded-2xl border bg-card">
                    <div className="flex items-center justify-between border-b px-4 py-3 sm:px-6">
                        <h2 className="text-lg font-bold">Recent campaigns</h2>
                        {recentCampaigns?.length > 0 && (
                            <Link
                                href={campaignIndex().url}
                                className="py-2 text-sm font-bold text-primary hover:underline"
                            >
                                See all
                            </Link>
                        )}
                    </div>
                    {recentCampaigns?.length > 0 ? (
                        <CampaignList campaigns={recentCampaigns} />
                    ) : (
                        <NoCampaigns />
                    )}
                </section>

                {messageTrends?.length > 0 && (
                    <section className="rounded-2xl border bg-card p-4 sm:p-6">
                        <h2 className="text-lg font-bold">
                            Messages, last 30 days
                        </h2>
                        <p className="mt-1 mb-4 flex gap-4 text-sm text-muted-foreground">
                            <span className="flex items-center gap-1.5">
                                <span className="h-0.5 w-4 bg-chart-1" />
                                Sent
                            </span>
                            <span className="flex items-center gap-1.5">
                                <span className="h-0.5 w-4 bg-chart-4" />
                                Failed
                            </span>
                        </p>
                        <div className="h-56">
                            <ResponsiveContainer width="100%" height="100%">
                                <LineChart
                                    data={messageTrends}
                                    margin={{ left: 0, right: 8, top: 4 }}
                                >
                                    <XAxis
                                        dataKey="date"
                                        minTickGap={32}
                                        tickLine={false}
                                        stroke="var(--muted-foreground)"
                                        fontSize={12}
                                    />
                                    <YAxis
                                        width={40}
                                        allowDecimals={false}
                                        tickLine={false}
                                        axisLine={false}
                                        stroke="var(--muted-foreground)"
                                        fontSize={12}
                                    />
                                    <Tooltip
                                        contentStyle={{
                                            background: 'var(--card)',
                                            borderColor: 'var(--border)',
                                            borderRadius: 10,
                                            color: 'var(--foreground)',
                                        }}
                                    />
                                    <Line
                                        type="monotone"
                                        dataKey="sent"
                                        name="Sent"
                                        stroke="var(--chart-1)"
                                        strokeWidth={2}
                                    />
                                    <Line
                                        type="monotone"
                                        dataKey="failed"
                                        name="Failed"
                                        stroke="var(--chart-4)"
                                        strokeWidth={2}
                                    />
                                </LineChart>
                            </ResponsiveContainer>
                        </div>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
