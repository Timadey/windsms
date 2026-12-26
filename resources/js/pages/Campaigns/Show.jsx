import { Head, Link, router } from '@inertiajs/react';
import { useEffect } from 'react';
import {
    ArrowLeft,
    CheckCircle,
    Users,
    MessageSquare,
    Calendar,
    Send,
    Repeat,
    Hash,
    Sparkles
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import AppLayout from '../../layouts/app-layout.jsx';
import { index as campaignIndex } from '../../routes/campaigns/index.ts';
import Pagination from '../../components/pagination.jsx';
import MessageCost from '../../components/billing/message-cost.jsx';
import { formatNaira } from '../../lib/money.js';
import CampaignMoment from '../../components/campaign-moment.jsx';
import StatusBadge from '../../components/status-badge.jsx';

export default function Show({ campaign, progress, unpaid }) {
    // Batches are sent and tracked in the background, so keep the figures fresh.
    useEffect(() => {
        if (!progress.live) return;

        const timer = setInterval(() => {
            if (!document.hidden) {
                router.reload({ only: ['campaign', 'progress', 'unpaid'] });
            }
        }, 5000);

        return () => clearInterval(timer);
    }, [progress.live]);

    const logs = campaign.logs?.data || campaign.logs || [];
    const paginationLinks = campaign.logs?.links || [];

    const successRate = campaign.total_recipients > 0
        ? Math.round((campaign.delivered_count / campaign.total_recipients) * 100)
        : 0;

    const awaiting = Math.max(
        campaign.sent_count -
            campaign.delivered_count -
            campaign.undelivered_count,
        0,
    );
    const segments = [
        { label: 'Delivered', value: campaign.delivered_count, bar: 'bg-success' },
        { label: 'Awaiting report', value: awaiting, bar: 'bg-sky' },
        { label: 'Not delivered', value: campaign.undelivered_count, bar: 'bg-danger' },
        { label: 'Failed to send', value: campaign.failed_count, bar: 'bg-warning' },
        { label: 'Waiting to send', value: campaign.pending_count ?? 0, bar: 'bg-muted' },
    ];

    // Calculate spintax variations count
    const calculateSpintaxVariations = (spintaxText) => {
        if (!spintaxText) return 0;

        // Match all {option1|option2|option3} patterns
        const regex = /\{([^}]+)\}/g;
        const matches = spintaxText.match(regex);

        if (!matches) return 1; // No spintax, just 1 variation

        let totalVariations = 1;

        matches.forEach(match => {
            // Remove the curly braces and split by pipe
            const options = match.slice(1, -1).split('|');
            totalVariations *= options.length;
        });

        return totalVariations;
    };

    const spintaxVariationsCount = calculateSpintaxVariations(campaign.spintax_message);

    return (
        <AppLayout>
            <Head title={`Campaign: ${campaign.name}`} />

            <div className="py-4 sm:py-8">
                <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <Link
                        href={campaignIndex().url}
                        className="inline-flex h-11 items-center gap-2 text-sm font-bold text-primary hover:underline"
                    >
                        <ArrowLeft className="size-4" />
                        All campaigns
                    </Link>

                    <div className="mb-4 flex flex-wrap items-center gap-x-3 gap-y-2 sm:mb-6">
                        <h1 className="min-w-0 text-2xl font-extrabold break-words sm:text-3xl">
                            {campaign.name}
                        </h1>
                        <StatusBadge status={campaign.status} />
                        {campaign.is_recurring && (
                            <Badge variant="outline">
                                <Repeat />
                                Recurring
                            </Badge>
                        )}
                        <p className="w-full text-sm text-muted-foreground">
                            Created{' '}
                            {new Date(campaign.created_at).toLocaleString([], {
                                dateStyle: 'medium',
                                timeStyle: 'short',
                            })}
                        </p>
                    </div>

                    <CampaignMoment
                        campaign={campaign}
                        unpaid={unpaid}
                        live={progress.live}
                    />

                    {/* Delivery progress */}
                    <section className="mb-4 rounded-2xl border bg-card p-4 sm:mb-6 sm:p-6">
                        <div className="flex flex-wrap items-baseline justify-between gap-x-4">
                            <h2 className="text-lg font-bold">Delivery</h2>
                            <p className="text-sm text-muted-foreground">
                                <span className="capitalize">{campaign.route}</span>{' '}
                                route
                                {progress.live && ', updating live'}
                            </p>
                        </div>
                        <p className="mt-3 text-sm">
                            <strong className="font-display text-3xl font-extrabold tracking-tight tabular-nums">
                                {successRate}%
                            </strong>{' '}
                            <span className="ml-1">delivered to</span>{' '}
                            {campaign.total_recipients.toLocaleString()}{' '}
                            {campaign.total_recipients === 1
                                ? 'recipient'
                                : 'recipients'}
                        </p>
                        <div
                            className="mt-3 flex h-2.5 overflow-hidden rounded-full bg-muted"
                            aria-hidden="true"
                        >
                            {segments.map(({ label, value, bar }) => (
                                <div
                                    key={label}
                                    className={`${bar} transition-[width]`}
                                    style={{
                                        width: `${(value / Math.max(campaign.total_recipients, 1)) * 100}%`,
                                    }}
                                />
                            ))}
                        </div>
                        <dl className="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-5">
                            {segments.map(({ label, value, bar }) => (
                                <div key={label}>
                                    <dt className="flex items-center gap-1.5 text-sm text-muted-foreground">
                                        <span
                                            className={`size-2.5 shrink-0 rounded-full border ${bar}`}
                                        />
                                        {label}
                                    </dt>
                                    <dd className="mt-0.5 font-display text-xl font-bold tabular-nums">
                                        {value.toLocaleString()}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        {campaign.held_kobo !== null && (
                            <p className="mt-4 border-t pt-4 text-sm text-muted-foreground">
                                Cost{' '}
                                <strong className="text-foreground">
                                    {formatNaira(campaign.cost_kobo)}
                                </strong>{' '}
                                at {formatNaira(campaign.price_per_page_kobo)} per page
                                {campaign.refunded_kobo > 0 &&
                                    `, after refunds of ${formatNaira(campaign.refunded_kobo)}`}
                            </p>
                        )}
                    </section>

                    {/* Campaign Details Grid */}
                    <div className="mb-4 grid gap-4 *:min-w-0 sm:mb-6 sm:gap-6 lg:grid-cols-2">
                        {/* Message */}
                        <div className="overflow-hidden rounded-2xl border bg-card">
                            <div className="border-b p-4 sm:px-6">
                                <div className="flex items-center gap-2">
                                    <MessageSquare className="h-5 w-5 text-muted-foreground" />
                                    <h2 className="text-lg font-bold">
                                        Message
                                    </h2>
                                </div>
                            </div>
                            <div className="p-4 sm:p-6">
                                <div className="mb-4">
                                    <label className="mb-2 block text-sm font-medium text-foreground">
                                        Original Message
                                    </label>
                                    <div className="rounded-lg border border-border bg-background p-4">
                                        <p className="whitespace-pre-wrap text-foreground">
                                            {campaign.message}
                                        </p>
                                    </div>
                                </div>

                                {campaign.spintax_message &&
                                    spintaxVariationsCount > 1 &&(
                                            <div>
                                                <div className="mb-3 flex items-center gap-2">
                                                    <Badge className="border-success/25 bg-success-bg text-success">
                                                        <Sparkles className="h-5 w-5" />
                                                        Mixture Active
                                                    </Badge>
                                                </div>
                                                <div className="rounded-lg border-2 border-success/25 bg-success-bg p-4">
                                                    <div className="mb-3 flex items-start gap-3">
                                                        <div className="rounded-full bg-success p-2">
                                                            <MessageSquare className="h-4 w-4 text-white" />
                                                        </div>
                                                        <div className="flex-1">
                                                            <h4 className="font-semibold text-success">
                                                                Unique Message
                                                                Variations
                                                            </h4>
                                                            <p className="mt-1 text-sm text-success">
                                                                Each recipient
                                                                will receive a
                                                                unique variation
                                                                of your message
                                                            </p>
                                                        </div>
                                                    </div>

                                                    {spintaxVariationsCount >
                                                        1 && (
                                                        <div className="mt-3 rounded-md bg-card p-3">
                                                            <div className="flex items-center justify-between">
                                                                <span className="text-sm font-medium text-foreground">
                                                                    Total
                                                                    Variations
                                                                    Available:
                                                                </span>
                                                                <span className="text-2xl font-bold text-success">
                                                                    {spintaxVariationsCount.toLocaleString()}
                                                                </span>
                                                            </div>
                                                            <div className="mt-2 flex items-center gap-2 text-xs text-muted-foreground">
                                                                <CheckCircle className="h-3 w-3 text-success" />
                                                                <span>
                                                                    100%
                                                                    Deliverability
                                                                </span>
                                                                <span className="text-muted-foreground">
                                                                    •
                                                                </span>
                                                                <span>
                                                                    Spam Filter
                                                                    Eliminated
                                                                </span>
                                                            </div>
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                        )}
                            </div>
                        </div>

                        {/* Campaign Details */}
                        <div className="space-y-6">
                            {/* Details */}
                            <div className="overflow-hidden rounded-2xl border bg-card">
                                <div className="border-b p-4 sm:px-6">
                                    <div className="flex items-center gap-2">
                                        <Calendar className="h-5 w-5 text-muted-foreground" />
                                        <h2 className="text-lg font-bold">
                                            Details
                                        </h2>
                                    </div>
                                </div>
                                <div className="p-4 sm:p-6">
                                    <div className="space-y-4">
                                        <div className="flex items-start justify-between">
                                            <div>
                                                <p className="text-sm text-muted-foreground">
                                                    Sender ID
                                                </p>
                                                <p className="mt-1 font-mono text-lg font-semibold text-foreground">
                                                    {campaign.sender_id}
                                                </p>
                                            </div>
                                            <Badge
                                                variant="outline"
                                                className="border-primary/25 bg-muted text-primary"
                                            >
                                                <Hash className="mr-1 h-3 w-3" />
                                                ID
                                            </Badge>
                                        </div>

                                        <div className="border-t pt-4">
                                            <p className="text-sm text-muted-foreground">
                                                Scheduled Dispatch
                                            </p>
                                            <div className="mt-2 flex items-center gap-2">
                                                <Send className="h-4 w-4 text-muted-foreground" />
                                                <p className="font-medium text-foreground">
                                                    {campaign.dispatch_at
                                                        ? new Date(
                                                              campaign.dispatch_at,
                                                          ).toLocaleString(
                                                              'en-US',
                                                              {
                                                                  dateStyle:
                                                                      'full',
                                                                  timeStyle:
                                                                      'short',
                                                              },
                                                          )
                                                        : 'Immediate dispatch'}
                                                </p>
                                            </div>
                                        </div>

                                        {campaign.is_recurring && (
                                            <div className="border-t pt-4">
                                                <p className="text-sm text-muted-foreground">
                                                    Recurrence
                                                </p>
                                                <div className="mt-2 flex items-center gap-2">
                                                    <Repeat className="h-4 w-4 text-muted-foreground" />
                                                    <p className="font-medium text-foreground">
                                                        Every{' '}
                                                        {
                                                            campaign.recurrence_interval
                                                        }{' '}
                                                        day(s)
                                                    </p>
                                                </div>
                                                {campaign.recurrence_end_date && (
                                                    <p className="mt-1 text-sm text-muted-foreground">
                                                        Until{' '}
                                                        {new Date(
                                                            campaign.recurrence_end_date,
                                                        ).toLocaleDateString()}
                                                    </p>
                                                )}
                                            </div>
                                        )}

                                        {campaign.recipient_type && (
                                            <div className="border-t pt-4">
                                                <p className="text-sm text-muted-foreground">
                                                    Recipient Type
                                                </p>
                                                <div className="mt-2 flex items-center gap-2">
                                                    <Users className="h-4 w-4 text-muted-foreground" />
                                                    <p className="font-medium text-foreground capitalize">
                                                        {
                                                            campaign.recipient_type
                                                        }
                                                    </p>
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Messages */}
                    <div className="overflow-hidden rounded-2xl border bg-card">
                        <div className="border-b p-4 sm:px-6">
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-2">
                                    <MessageSquare className="h-5 w-5 text-muted-foreground" />
                                    <h2 className="text-lg font-bold">
                                        Messages
                                    </h2>
                                </div>
                            </div>
                        </div>

                        <div className="p-4 sm:p-6">
                            {logs && logs.length > 0 ? (
                                <>
                                    <div className="overflow-x-auto">
                                        <Table className="stack-on-phone">
                                            <TableHeader>
                                                <TableRow className="bg-background">
                                                    <TableHead className="font-semibold">
                                                        Status
                                                    </TableHead>
                                                    <TableHead className="font-semibold">
                                                        Subscriber
                                                    </TableHead>
                                                    <TableHead className="font-semibold">
                                                        Phone Number
                                                    </TableHead>
                                                    <TableHead className="font-semibold">
                                                        Message Sent
                                                    </TableHead>
                                                    <TableHead className="font-semibold">
                                                        Cost
                                                    </TableHead>
                                                    <TableHead className="font-semibold">
                                                        Sent At
                                                    </TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {logs.map((log) => {
                                                    return (
                                                        <TableRow
                                                            key={log.id}
                                                            className="hover:bg-background"
                                                        >
                                                            <TableCell>
                                                                <div className="flex items-center gap-2">
                                                                    <StatusBadge status={log.status} />
                                                                    {log.delivery_status && (
                                                                        <span
                                                                            className="text-xs text-muted-foreground"
                                                                            title={log.provider_status || ''}
                                                                        >
                                                                            {log.delivery_status}
                                                                        </span>
                                                                    )}
                                                                </div>
                                                            </TableCell>
                                                            <TableCell className="font-medium">
                                                                {log.subscriber?.name ?? (
                                                                    <span className="hidden md:inline">
                                                                        N/A
                                                                    </span>
                                                                )}
                                                            </TableCell>
                                                            <TableCell>
                                                                <span className="font-mono text-sm">
                                                                    {log
                                                                        .subscriber
                                                                        ?.phone_number ||
                                                                        log.phone_number}
                                                                </span>
                                                            </TableCell>
                                                            <TableCell>
                                                                <div className="md:max-w-md">
                                                                    <p className="md:truncate text-sm text-muted-foreground">
                                                                        {
                                                                            log.message_sent
                                                                        }
                                                                    </p>
                                                                </div>
                                                            </TableCell>
                                                            <TableCell className="text-sm">
                                                                <MessageCost log={log} />
                                                            </TableCell>
                                                            <TableCell className="text-sm text-muted-foreground">
                                                                {log.sent_at
                                                                    ? new Date(
                                                                          log.sent_at,
                                                                      ).toLocaleString(
                                                                          'en-US',
                                                                          {
                                                                              month: 'short',
                                                                              day: 'numeric',
                                                                              hour: '2-digit',
                                                                              minute: '2-digit',
                                                                          },
                                                                      )
                                                                    : '-'}
                                                            </TableCell>
                                                        </TableRow>
                                                    );
                                                })}
                                            </TableBody>
                                        </Table>
                                    </div>
                                    <div className="mt-4">
                                        <Pagination links={paginationLinks} />
                                    </div>
                                </>
                            ) : (
                                <div className="py-16 text-center">
                                    <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-muted">
                                        <MessageSquare className="h-8 w-8 text-muted-foreground" />
                                    </div>
                                    <h3 className="mb-2 text-lg font-medium text-foreground">
                                        No messages yet
                                    </h3>
                                    <p className="text-sm text-muted-foreground">
                                        Messages will appear here once the
                                        campaign is dispatched.
                                    </p>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
