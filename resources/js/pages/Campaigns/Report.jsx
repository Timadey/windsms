import { number } from '@/components/phone/campaign-row';
import Chip from '@/components/phone/chip';
import Pager from '@/components/phone/pager';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { cn } from '@/lib/utils';
import { Link, router } from '@inertiajs/react';
import { Check, CircleAlert, Clock } from 'lucide-react';
import { useState } from 'react';
import { formatNaira } from '../../lib/money.js';
import { formatWhen } from '../../lib/when.js';
import topUp from '../../routes/billing/top-up/index.ts';
import campaigns from '../../routes/campaigns/index.ts';

const tabs = [
    { value: 'delivered', name: 'Delivered', icon: Check, tone: 'bg-success-bg text-success', empty: 'Nothing has landed yet.' },
    { value: 'awaiting', name: 'Awaiting', icon: Clock, tone: 'bg-muted text-primary', empty: 'Every message has an answer.' },
    { value: 'failed', name: 'Failed', icon: CircleAlert, tone: 'bg-danger-bg text-danger', empty: 'No failures. Everyone was reached.' },
];

function Money({ entry }) {
    if (entry.money === 'refunded') return <Chip tone="green">Refunded {formatNaira(entry.price_kobo)}</Chip>;
    if (entry.money === 'checking') return <Chip>Checking</Chip>;
    if (entry.money === 'unconfirmed') return <Chip>Never confirmed</Chip>;
    if (entry.money === 'free') return <Chip>Not charged</Chip>;
    return null;
}

function Entry({ entry, tab }) {
    const Icon = tab.icon;

    return (
        <li className="flex min-h-[60px] items-center gap-3 border-b py-2">
            <span className={cn('flex size-9 shrink-0 items-center justify-center rounded-xl', tab.tone)}>
                <Icon className="size-[22px]" strokeWidth={1.8} />
            </span>
            <span className="min-w-0 flex-1">
                <span className="block text-[15px] font-bold tabular-nums">{entry.phone}</span>
                <span className="block truncate text-[13px] text-muted-foreground">{entry.name || 'No name'}</span>
            </span>
            <span className="flex flex-col items-end gap-1 text-right">
                {entry.reason && <span className="text-xs font-bold text-danger">{entry.reason}</span>}
                {tab.value === 'delivered' && entry.at && (
                    <span className="text-xs text-muted-foreground">{formatWhen(entry.at)}</span>
                )}
                <Money entry={entry} />
            </span>
        </li>
    );
}

function failedNote({ failed, refunded, checking }, resend) {
    const parts = [];
    if (refunded + checking > 0) {
        parts.push(
            `We refund each failed message once the network confirms it: ${number(refunded)} done, ${number(checking)} still being checked.`,
        );
    } else if (failed > 0) {
        parts.push('These were never sent, so you were not charged for them.');
    }
    if (resend?.on_dnd > 0) {
        parts.push(
            `${number(resend.on_dnd)} of these ${resend.on_dnd === 1 ? 'has' : 'have'} blocked marketing SMS. If this was an important update and not an advert, you can resend it as one.`,
        );
        if (resend.needs_sender) parts.push('Your sender ID needs approval for important updates first.');
        if (resend.done) parts.push('You have already resent them.');
    }
    return parts.join(' ');
}

function Resend({ campaign, resend, summary, balanceKobo }) {
    const [sending, setSending] = useState(false);
    const others = summary.failed - resend.count;
    const label = `Resend ${number(resend.count)} as important updates · ${formatNaira(resend.total_kobo)}`;
    const short = resend.total_kobo - balanceKobo;

    return (
        <>
            {short > 0 ? (
                <Button asChild size="xl" className="h-auto min-h-12 whitespace-normal">
                    <Link href={topUp.create({ query: { amount: Math.ceil(short / 500_00) * 500_00, return: `campaign:${campaign.id}` } }).url}>
                        Top up to resend {number(resend.count)} as important updates
                    </Link>
                </Button>
            ) : (
                <Button
                    size="xl"
                    disabled={sending}
                    onClick={() =>
                        router.post(campaigns.resend(campaign.id).url, { quoted_kobo: resend.total_kobo }, {
                            onStart: () => setSending(true),
                            onFinish: () => setSending(false),
                        })
                    }
                >
                    {sending && <Spinner />}
                    {label}
                </Button>
            )}
            {others > 0 && (
                <p className="text-center text-xs text-muted-foreground">
                    The other {number(others)} can't be reached right now.
                </p>
            )}
        </>
    );
}

export default function Report({ campaign, tab, summary, numbers, resend, balanceKobo }) {
    const current = tabs.find(({ value }) => value === tab);
    const canResend = resend && resend.count > 0 && resend.total_kobo !== null && !resend.needs_sender && !resend.done;
    const note = tab === 'failed' && summary.failed > 0 && failedNote(summary, resend);

    return (
        <PhoneLayout
            title={campaign.name}
            back={campaigns.show(campaign.id).url}
            className="gap-3"
            footer={canResend && <Resend campaign={campaign} resend={resend} summary={summary} balanceKobo={balanceKobo} />}
        >
            <nav aria-label="Results" className="-mx-5 flex border-b px-3 tabular-nums">
                {tabs.map(({ value, name }) => (
                    <Link
                        key={value}
                        href={campaigns.report(campaign.id, { query: { tab: value } }).url}
                        aria-current={value === tab ? 'page' : undefined}
                        className={cn(
                            'flex min-h-11 flex-1 items-center justify-center border-b-[3px] text-sm',
                            value === tab ? 'border-primary font-bold' : 'border-transparent font-semibold text-muted-foreground',
                        )}
                    >
                        {name} {number(summary[value])}
                    </Link>
                ))}
            </nav>
            {note && <p className="rounded-xl bg-muted p-3 text-[13px]">{note}</p>}
            {numbers.data.length > 0 ? (
                <ul>
                    {numbers.data.map((entry) => (
                        <Entry key={entry.id} entry={entry} tab={current} />
                    ))}
                </ul>
            ) : (
                <p className="py-8 text-center text-sm text-muted-foreground">{current.empty}</p>
            )}
            <Pager page={numbers} back="Back" next="Next" />
        </PhoneLayout>
    );
}
