import BrandIcon from '@/components/brand-icon';
import BottomSheet from '@/components/phone/bottom-sheet';
import { BluePanel } from '@/components/phone/breeze';
import { number } from '@/components/phone/campaign-row';
import Field from '@/components/phone/field';
import FilterChips from '@/components/phone/filter-chips';
import Pager from '@/components/phone/pager';
import { Button } from '@/components/ui/button';
import PhoneLayout from '@/layouts/phone-layout';
import { cn } from '@/lib/utils';
import { Link, useForm } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useState } from 'react';
import { formatNaira } from '../../lib/money.js';
import { dayGroup, formatTime } from '../../lib/when.js';
import { routeNames } from '../../lib/routes.js';
import billing from '../../routes/billing/index.ts';
import topUp from '../../routes/billing/top-up/index.ts';
import campaigns from '../../routes/campaigns/index.ts';

const whole = (kobo) => `₦${number(kobo / 100)}`;

function estimate(balanceKobo, prices) {
    const count = (price) => (price ? number(Math.floor(balanceKobo / price)) : null);
    const parts = [
        count(prices.promotional) && `${count(prices.promotional)} offers`,
        count(prices.corporate) && `${count(prices.corporate)} important updates`,
    ].filter(Boolean);

    return parts.length ? `About ${parts.join(' or ')}` : null;
}

function Reminder({ reminderKobo }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ naira: String((reminderKobo ?? 2000_00) / 100) });

    const save = (kobo) => {
        form.transform(() => ({ low_balance_kobo: kobo }));
        form.put(billing.reminder().url, { preserveScroll: true, onSuccess: () => setOpen(false) });
    };

    return (
        <BottomSheet
            open={open}
            onOpenChange={setOpen}
            title="Low balance reminder"
            trigger={
                <button
                    type="button"
                    className="flex min-h-11 items-center gap-2.5 rounded-xl bg-warning-bg px-3 py-2.5 text-left text-[13px] font-semibold text-warning"
                >
                    <Bell className="size-5 shrink-0" />
                    <span className="flex-1">
                        {reminderKobo
                            ? `We'll email you when your balance is under ${whole(reminderKobo)}`
                            : 'Remind me when my balance is under ₦2,000'}
                    </span>
                    <span className="font-bold">{reminderKobo ? 'Change' : 'Set'}</span>
                </button>
            }
        >
            <form
                className="flex flex-col gap-3 pt-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    save(Number(form.data.naira) * 100);
                }}
            >
                <Field
                    label="Email me when my balance is under"
                    prefix="₦"
                    inputMode="numeric"
                    required
                    value={form.data.naira}
                    onChange={(e) => form.setData('naira', e.target.value.replace(/\D/g, '').slice(0, 7))}
                    error={form.errors.low_balance_kobo}
                />
                <Button size="xl" disabled={form.processing}>Save reminder</Button>
                {reminderKobo && (
                    <Button type="button" size="xl" variant="ghost" className="text-primary" disabled={form.processing} onClick={() => save(null)}>
                        Turn off
                    </Button>
                )}
            </form>
        </BottomSheet>
    );
}

const messages = (count) => `${number(count)} ${Number(count) === 1 ? 'message' : 'messages'}`;

/** The two lines of text for each kind of entry. */
function describe({ type, amount_kobo: amount, campaign, messages: count, description, payment, at }) {
    if (type === 'top_up') {
        const fee = payment?.fee_kobo ? `${formatNaira(payment.fee_kobo)} provider fee · ` : '';
        return ['Top up', `${fee}${formatTime(at)}`];
    }
    if (type === 'adjustment') return [amount > 0 ? 'Credited by admin' : 'Debited by admin', description];
    if (campaign && type === 'refund') {
        return count
            ? [`Refund: ${campaign.name}`, `${messages(count).replace(' ', ' failed ')}, confirmed`]
            : [`Refund: ${campaign.name}`, 'Cost less than the most it could'];
    }
    if (campaign) {
        return [campaign.name, `${count ? `${messages(count)} · ` : ''}${routeNames[campaign.route]}`];
    }

    // One-off messages, and entries from before the counts were kept.
    const [title, ...rest] = description.split(': ');
    return rest.length ? [title, rest.join(': ')] : [description, formatTime(at)];
}

function Entry({ entry }) {
    const [title, detail] = describe(entry);
    const incoming = entry.amount_kobo > 0;
    const href = entry.payment
        ? topUp.show(entry.payment.reference).url
        : entry.campaign
          ? campaigns.show(entry.campaign.id).url
          : null;
    const Row = href ? Link : 'div';

    return (
        <li className="border-b">
            <Row {...(href && { href })} className="flex min-h-[60px] items-center gap-3 py-2">
                <span
                    className={cn(
                        'flex size-10 shrink-0 items-center justify-center rounded-xl',
                        incoming ? 'bg-success-bg text-success' : 'bg-muted text-primary',
                    )}
                >
                    <BrandIcon name={incoming || entry.type === 'dispute' ? 'top-up' : entry.type === 'adjustment' ? 'wallet' : 'send'} className="size-[22px]" />
                </span>
                <span className="min-w-0 flex-1">
                    <span className="block truncate text-[15px] font-bold">{title}</span>
                    <span className="block text-[13px] text-muted-foreground tabular-nums">{detail}</span>
                </span>
                <span className={cn('text-[15px] font-bold tabular-nums', incoming && 'text-success')}>
                    {incoming ? '+' : '−'}
                    {formatNaira(Math.abs(entry.amount_kobo))}
                </span>
            </Row>
        </li>
    );
}

export default function Wallet({ balanceKobo, heldKobo, prices, reminderKobo, filter, entries, unfinished }) {
    const groups = Object.entries(groupByDay(entries.data));
    const show = (value) => billing.index({ query: { show: value ?? undefined } }).url;

    return (
        <PhoneLayout title="Wallet" tab="wallet" className="gap-3.5 pt-3.5">
            <BluePanel>
                <p className="text-[13px] text-mist">Balance</p>
                <p className="font-display text-[32px] leading-tight font-extrabold tracking-tight tabular-nums">
                    {formatNaira(balanceKobo)}
                </p>
                <p className="mt-1 text-[13px] text-mist tabular-nums">{estimate(balanceKobo, prices)}</p>
                {heldKobo > 0 && (
                    <p className="text-[13px] text-mist tabular-nums">
                        {formatNaira(heldKobo)} set aside for messages on their way
                    </p>
                )}
                <Button asChild size="xl" variant="onBlue" className="mt-4 w-full">
                    <Link href={topUp.create().url}>
                        <BrandIcon name="top-up" />
                        Top up
                    </Link>
                </Button>
            </BluePanel>

            {unfinished && (
                <Link
                    href={topUp.show(unfinished.reference).url}
                    className="flex min-h-11 items-center gap-2.5 rounded-xl bg-muted px-3 py-2.5 text-[13px] font-semibold text-primary"
                >
                    <span className="flex-1">
                        Your {formatNaira(unfinished.amount_kobo)} top up isn't finished
                    </span>
                    <span className="font-bold">Check</span>
                </Link>
            )}

            <Reminder key={reminderKobo} reminderKobo={reminderKobo} />

            <FilterChips
                label="Filter history"
                current={filter}
                items={[
                    { value: null, name: 'All', href: show(null) },
                    { value: 'top-ups', name: 'Top ups', href: show('top-ups') },
                    { value: 'spending', name: 'Spending', href: show('spending') },
                ]}
            />

            {entries.data.length === 0 && (
                <p className="py-6 text-center text-sm text-muted-foreground">
                    {filter === 'spending' ? 'You have not sent anything yet.' : 'Your top ups will show here.'}
                </p>
            )}
            {groups.map(([day, list]) => (
                <section key={day}>
                    <h2 className="py-1 font-sans text-xs font-bold tracking-[0.08em] text-muted-foreground uppercase">
                        {day}
                    </h2>
                    <ul>
                        {list.map((entry) => (
                            <Entry key={entry.id} entry={entry} />
                        ))}
                    </ul>
                </section>
            ))}
            <Pager page={entries} />
        </PhoneLayout>
    );
}

function groupByDay(list) {
    return list.reduce((groups, entry) => {
        (groups[dayGroup(entry.at)] ??= []).push(entry);
        return groups;
    }, {});
}
