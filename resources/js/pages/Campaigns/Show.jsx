import Kito from '@/components/kito';
import { number, stages } from '@/components/phone/campaign-row';
import Chip from '@/components/phone/chip';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { Link, router, usePage } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
import { useEffect, useState } from 'react';
import { formatNaira } from '../../lib/money.js';
import { formatWhen } from '../../lib/when.js';
import { routeNames } from '../../lib/routes.js';
import topUp from '../../routes/billing/top-up/index.ts';
import campaigns from '../../routes/campaigns/index.ts';

const repeats = { daily: 'Every day', weekly: 'Every week', monthly: 'Every month', custom: 'Every few days' };
const poses = { sending: 'sending', done: 'sent', failed: 'oops', scheduled: 'waiting', repeats: 'waiting', paused: 'running-low' };

function useLive(live) {
    useEffect(() => {
        if (!live) return;
        const timer = setInterval(() => {
            if (!document.hidden) router.reload({ showProgress: false });
        }, 5000);
        return () => clearInterval(timer);
    }, [live]);
}

function Tile({ value, label, className }) {
    return (
        <div className={`flex-1 rounded-[14px] p-3 ${className}`}>
            <dd className="font-display text-2xl leading-tight font-extrabold tabular-nums">{number(value)}</dd>
            <dt className="text-xs font-bold">{label}</dt>
        </div>
    );
}

function Refunds({ refunded, refunded_kobo: kobo, checking }) {
    const others = checking === 1 ? '1 other is' : `${number(checking)} others are`;

    return (
        <p className="flex items-center gap-2.5 rounded-[14px] border bg-card px-3 py-2.5 text-[13px] tabular-nums">
            <RefreshCw className="size-[22px] shrink-0 text-primary" strokeWidth={1.8} />
            <span>
                {refunded > 0 && (
                    <>
                        <strong>{formatNaira(kobo)} refunded</strong> for {number(refunded)} confirmed{' '}
                        {refunded === 1 ? 'failure' : 'failures'}.{' '}
                        {checking > 0 && `${others} still being checked with the network.`}
                    </>
                )}
                {refunded === 0 &&
                    `${number(checking)} failed ${checking === 1 ? 'message is' : 'messages are'} still being checked with the network. We refund each one once it is confirmed.`}
            </span>
        </p>
    );
}

function Versions({ versions }) {
    return (
        <section className="rounded-2xl border bg-card px-4 pt-3.5 pb-1.5">
            <h2 className="font-sans text-[15px] font-bold tracking-normal">How each version is doing</h2>
            {versions.map((version, i) => (
                <details key={i} className="border-b last:border-b-0">
                    <summary className="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm tabular-nums">
                        <span className="w-[76px] font-bold">Version {String.fromCharCode(65 + i)}</span>
                        <span className="h-1.5 flex-1 overflow-hidden rounded bg-border">
                            <span
                                className="block h-full bg-success"
                                style={{ width: `${version.total ? (version.delivered / version.total) * 100 : 0}%` }}
                            />
                        </span>
                        <span className="w-[92px] text-right text-muted-foreground">
                            {number(version.delivered)} of {number(version.total)}
                        </span>
                    </summary>
                    <p className="pb-3 text-[13px] wrap-break-word text-muted-foreground">{version.text}</p>
                </details>
            ))}
        </section>
    );
}

/** Not sent yet: say what is missing, and offer it. */
function Paused({ campaign, unpaid }) {
    const [starting, setStarting] = useState(false);
    const short = unpaid?.shortfall_kobo > 0;
    const topUpKobo = short ? Math.ceil(unpaid.shortfall_kobo / 500_00) * 500_00 : 0;

    return (
        <section role="alert" className="flex flex-col gap-3 rounded-2xl bg-warning-bg p-4">
            <div>
                <h2 className="font-sans text-[15px] font-bold tracking-normal">
                    {short ? `Your wallet is ${formatNaira(unpaid.shortfall_kobo)} short` : 'This campaign has not been sent'}
                </h2>
                <p className="text-[13px] text-warning tabular-nums">
                    {short
                        ? `It can cost up to ${formatNaira(unpaid.total_kobo)} and you have ${formatNaira(unpaid.balance_kobo)}. Top up, then send it from here.`
                        : unpaid
                          ? `Your balance covers it. It can cost up to ${formatNaira(unpaid.total_kobo)}.`
                          : 'It stopped before it finished. Nobody will get it twice.'}
                </p>
            </div>
            {short ? (
                <Button asChild size="xl">
                    <Link href={topUp.create({ query: { amount: topUpKobo, return: `campaign:${campaign.id}` } }).url}>
                        Top up ₦{number(topUpKobo / 100)}
                    </Link>
                </Button>
            ) : (
                <Button
                    size="xl"
                    disabled={starting}
                    onClick={() =>
                        router.post(campaigns.restart(campaign.id).url, {}, {
                            preserveScroll: true,
                            onStart: () => setStarting(true),
                            onFinish: () => setStarting(false),
                        })
                    }
                >
                    {starting && <Spinner />}
                    Send now
                </Button>
            )}
        </section>
    );
}

function Details({ campaign, summary }) {
    const waiting = ['scheduled', 'repeats', 'paused'].includes(campaign.stage);
    const items = [
        ['From', campaign.sender_id],
        ['Kind', routeNames[campaign.route]],
        [waiting ? 'Goes out' : 'Started', campaign.stage === 'paused' ? 'When you send it' : formatWhen(campaign.at)],
        waiting ? ['People', number(campaign.total_recipients)] : ['Charged', formatNaira(summary.cost_kobo)],
        campaign.recurrence_type && ['Repeats', repeats[campaign.recurrence_type]],
    ].filter(Boolean);

    return (
        <section className="flex flex-col gap-3 rounded-2xl border bg-card p-4 text-[13px]">
            <dl className="grid grid-cols-2 gap-3 tabular-nums">
                {items.map(([label, value]) => (
                    <div key={label}>
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="font-bold wrap-break-word">{value}</dd>
                    </div>
                ))}
            </dl>
            {summary.versions.length === 0 && (
                <div className="border-t pt-3">
                    <p className="text-muted-foreground">Message</p>
                    <p className="text-sm wrap-break-word whitespace-pre-line">{campaign.message}</p>
                </div>
            )}
        </section>
    );
}

export default function Show({ campaign, summary, unpaid, live }) {
    useLive(live);
    // The notice at the top already says why, and sending would be refused.
    const onHold = Boolean(usePage().props.auth.user.wallet_frozen_at);
    const stage = stages[campaign.stage] ?? stages.draft;
    const started = !['scheduled', 'repeats'].includes(campaign.stage) && !(campaign.stage === 'paused' && unpaid);
    const share = (value) => `${summary.total ? (value / summary.total) * 100 : 0}%`;

    return (
        <PhoneLayout
            title={campaign.name}
            back={campaigns.index().url}
            className="gap-3.5"
            action={<Chip tone={stage.tone}>{stage.label}</Chip>}
        >
            <div className="flex items-center gap-3">
                <Kito pose={poses[campaign.stage] ?? 'waiting'} className="w-18" />
                {started ? (
                    <div>
                        <p className="font-display text-[30px] leading-tight font-extrabold tracking-tight tabular-nums">
                            {number(summary.delivered)}{' '}
                            <span className="text-lg text-muted-foreground">of {number(summary.total)} delivered</span>
                        </p>
                        {live && (
                            <p role="status" className="flex items-center gap-1.5 text-[13px] text-muted-foreground">
                                <span className="size-2 animate-pulse rounded-full bg-success motion-reduce:animate-none" />
                                Updating live
                            </p>
                        )}
                    </div>
                ) : (
                    <p className="font-display text-2xl leading-tight font-extrabold">
                        {campaign.stage === 'paused' ? 'Waiting for you' : `Going out ${formatWhen(campaign.at).replace(/^T/, 't')}`}
                    </p>
                )}
            </div>

            {campaign.stage === 'paused' && !onHold && <Paused campaign={campaign} unpaid={unpaid} />}

            {started && (
                <>
                    <div aria-hidden="true" className="flex h-3.5 gap-0.5 overflow-hidden rounded-lg bg-border">
                        <span className="bg-success transition-[width]" style={{ width: share(summary.delivered) }} />
                        <span className="bg-sky transition-[width]" style={{ width: share(summary.awaiting) }} />
                        <span className="bg-danger transition-[width]" style={{ width: share(summary.failed) }} />
                    </div>
                    <dl className="flex gap-2 [&>div]:flex [&>div]:flex-col">
                        <Tile value={summary.delivered} label="Delivered" className="bg-success-bg text-success" />
                        <Tile value={summary.awaiting} label="Awaiting" className="bg-muted text-[#0f4c99] dark:text-secondary-foreground" />
                        <Tile value={summary.failed} label="Failed" className="bg-danger-bg text-danger" />
                    </dl>
                    {summary.awaiting > 0 && (
                        <p className="text-[13px] text-muted-foreground">
                            Awaiting means the network has it but the phone hasn't confirmed yet. Most land within a few
                            minutes.
                        </p>
                    )}
                    {summary.refunded + summary.checking > 0 && <Refunds {...summary} />}
                    {summary.versions.length > 0 && <Versions versions={summary.versions} />}
                </>
            )}
            <Details campaign={campaign} summary={summary} />
            {started && (
                <Button asChild size="xl" variant="outline">
                    <Link href={campaigns.report(campaign.id).url}>See every number</Link>
                </Button>
            )}
        </PhoneLayout>
    );
}
