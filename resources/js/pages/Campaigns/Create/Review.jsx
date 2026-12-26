import BrandIcon from '@/components/brand-icon';
import Kito from '@/components/kito';
import BottomSheet from '@/components/phone/bottom-sheet';
import { number } from '@/components/phone/campaign-row';
import Choice from '@/components/phone/choice';
import Field, { fieldBox } from '@/components/phone/field';
import Segmented from '@/components/phone/segmented';
import Steps from '@/components/phone/steps';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { cn } from '@/lib/utils';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Clock } from 'lucide-react';
import { useState } from 'react';
import { formatNaira } from '../../../lib/money.js';
import { formatWhen } from '../../../lib/when.js';
import topUp from '../../../routes/billing/top-up/index.ts';
import campaigns from '../../../routes/campaigns/index.ts';

const people = (count) => `${number(count)} ${count === 1 ? 'person' : 'people'}`;
const pagesOf = (count) => `${number(count)} ${count === 1 ? 'page' : 'pages'}`;
const save = (changes, options) =>
    router.put(campaigns.create.review.save().url, changes, { preserveScroll: true, preserveState: true, ...options });

// What a top-up from here suggests: enough, in round figures.
const suggestTopUp = (shortfall) => Math.ceil(shortfall / 500_00) * 500_00;

function Row({ label, value, action }) {
    return (
        <div className="flex min-h-12 items-center gap-2.5 border-b py-1 last:border-b-0">
            <span className="w-18 shrink-0 text-[13px] text-muted-foreground">{label}</span>
            <span className="min-w-0 flex-1 text-sm font-bold wrap-break-word tabular-nums">{value}</span>
            {action}
        </div>
    );
}

const editStyle = 'flex min-h-11 items-center text-[13px] font-bold text-primary underline';
const Edit = ({ href, of }) => (
    <Link href={href} aria-label={`Edit ${of}`} className={editStyle}>Edit</Link>
);

function Name({ name }) {
    const [open, setOpen] = useState(false);
    const [value, setValue] = useState(name);

    return (
        <BottomSheet
            open={open}
            onOpenChange={setOpen}
            title="Campaign name"
            trigger={<button type="button" aria-label="Edit name" className={editStyle}>Edit</button>}
        >
            <form
                className="flex flex-col gap-3 pt-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    save({ name: value }, { onSuccess: () => setOpen(false) });
                }}
            >
                <Field label="Name" hint="Only you see this." maxLength={100} value={value} onChange={(e) => setValue(e.target.value)} />
                <Button size="xl">Save</Button>
            </form>
        </BottomSheet>
    );
}

const routes = [
    { value: 'promotional', name: 'Promo', hint: 'Offers and news. Won’t reach numbers on Do Not Disturb.' },
    { value: 'corporate', name: 'Corporate', hint: 'Alerts and OTPs. Reaches Do Not Disturb numbers too.' },
];

function Routes({ value, prices, corporateSender }) {
    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="mb-1.5 text-[13px] font-semibold text-muted-foreground">Route</legend>
            {routes.map((route) => {
                const price = prices[route.value];
                const blocked = route.value === 'corporate' && !corporateSender;

                return (
                    <Choice
                        key={route.value}
                        type="radio"
                        name="route"
                        align="start"
                        className="rounded-xl p-3"
                        checked={route.value === value}
                        disabled={!price || blocked}
                        onChange={() => save({ route: route.value })}
                    >
                        <span className="flex-1">
                            <span className="flex justify-between text-[15px] font-bold tabular-nums">
                                <span>{route.name}</span>
                                <span>{price ? `${formatNaira(price)}/page` : 'Not available yet'}</span>
                            </span>
                            <span className="block text-[13px] text-muted-foreground">
                                {route.hint}
                                {blocked && ' Your sender ID needs approval for this route first.'}
                            </span>
                        </span>
                    </Choice>
                );
            })}
        </fieldset>
    );
}

const repeats = [
    ['', "Don't repeat"],
    ['daily', 'Every day'],
    ['weekly', 'Every week'],
    ['monthly', 'Every month'],
    ['custom', 'Every few days'],
];

/** For datetime-local, which has no time zone: Lagos, like everything else. */
const lagosInput = (date) =>
    new Date(date.getTime() + 60 * 60 * 1000).toISOString().slice(0, 16);

function tomorrowMorning() {
    return `${lagosInput(new Date(Date.now() + 24 * 60 * 60 * 1000)).slice(0, 10)}T09:00`;
}

function When({ draft }) {
    const { errors } = usePage().props;
    const [later, setLater] = useState(Boolean(draft.dispatch_at));
    const [at, setAt] = useState(draft.dispatch_at ?? '');

    const choose = (value) => {
        const next = value === 'later' ? at || tomorrowMorning() : null;
        setLater(value === 'later');
        if (next) setAt(next);
        save({ dispatch_at: next });
    };

    return (
        <div className="flex flex-col gap-2.5">
            <div className="flex flex-col gap-1.5">
                <span className="text-[13px] font-semibold text-muted-foreground">When</span>
                <Segmented
                    label="When"
                    value={later ? 'later' : 'now'}
                    onChange={choose}
                    options={[
                        { value: 'now', name: 'Send now' },
                        { value: 'later', name: 'Schedule', icon: <Clock /> },
                    ]}
                />
            </div>
            {later && (
                <>
                    <Field
                        label="Date and time"
                        type="datetime-local"
                        min={lagosInput(new Date())}
                        value={at}
                        onChange={(e) => setAt(e.target.value)}
                        onBlur={() => at && at !== draft.dispatch_at && save({ dispatch_at: at })}
                        error={errors.dispatch_at}
                    />
                    <div className="grid grid-cols-2 gap-2.5">
                        <div className={cn('flex flex-col gap-1.5', !draft.recurrence_type && 'col-span-2')}>
                            <label htmlFor="repeat" className="text-[13px] font-semibold text-muted-foreground">Repeat</label>
                            <div className={fieldBox}>
                                <select
                                    id="repeat"
                                    value={draft.recurrence_type ?? ''}
                                    onChange={(e) => save({ recurrence_type: e.target.value || null, recurrence_interval: e.target.value === 'custom' ? 3 : null })}
                                    className="h-11 w-full rounded-[10px] bg-transparent px-2.5 text-base font-medium outline-none"
                                >
                                    {repeats.map(([value, name]) => (
                                        <option key={value} value={value}>{name}</option>
                                    ))}
                                </select>
                            </div>
                        </div>
                        {draft.recurrence_type && (
                            <Field
                                label="Last day (optional)"
                                type="date"
                                min={lagosInput(new Date()).slice(0, 10)}
                                defaultValue={draft.recurrence_end_date ?? ''}
                                onBlur={(e) => e.target.value !== (draft.recurrence_end_date ?? '') && save({ recurrence_end_date: e.target.value || null })}
                                error={errors.recurrence_end_date}
                            />
                        )}
                    </div>
                    {draft.recurrence_type === 'custom' && (
                        <Field
                            label="Days between messages"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={365}
                            defaultValue={draft.recurrence_interval ?? 3}
                            onBlur={(e) => save({ recurrence_interval: Number(e.target.value) || 1 })}
                            error={errors.recurrence_interval}
                        />
                    )}
                </>
            )}
        </div>
    );
}

function Cost({ quote, balanceKobo, short }) {
    const even = quote.pages === quote.recipients * quote.max_pages_per_message;
    const sum = even
        ? `${number(quote.recipients)} × ${pagesOf(quote.max_pages_per_message)} × ${formatNaira(quote.price_per_page_kobo)}`
        : `${pagesOf(quote.pages)} × ${formatNaira(quote.price_per_page_kobo)}`;

    return (
        <section aria-label="Cost" className="flex flex-col gap-2 rounded-2xl bg-ink p-4 text-white tabular-nums">
            <div className="flex justify-between gap-3 text-[13px] text-field">
                <span>{short ? 'Most it can cost' : sum}</span>
                <span>{short ? 'Your balance' : 'Balance after'}</span>
            </div>
            <div className="flex items-baseline justify-between gap-3">
                <span className="font-display text-[26px] leading-tight font-extrabold">{formatNaira(quote.total_kobo)}</span>
                <span className={cn('text-[15px] font-bold', short ? 'text-[#ffb4a8]' : 'text-sky')}>
                    {formatNaira(short ? balanceKobo : balanceKobo - quote.total_kobo)}
                </span>
            </div>
            {!short && (
                <p className="text-xs text-field">
                    This is the most it can cost, based on your longest version. Failed messages come back to your
                    wallet once confirmed.
                </p>
            )}
        </section>
    );
}

function TestMessage({ test }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ phone: test.phone ?? '' });

    return (
        <BottomSheet
            open={open}
            onOpenChange={setOpen}
            title="Send a test"
            trigger={
                <button type="button" className="min-h-11 text-center text-sm font-bold text-primary underline">
                    Send a test to my phone first
                </button>
            }
        >
            <form
                className="flex flex-col gap-3 pt-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(campaigns.create.test().url, { preserveScroll: true, preserveState: true, onSuccess: () => setOpen(false) });
                }}
            >
                <Field
                    label="Phone number"
                    type="tel"
                    required
                    placeholder="0803 456 7890"
                    value={form.data.phone}
                    onChange={(e) => form.setData('phone', e.target.value)}
                    error={form.errors.phone}
                    hint="It costs the same as one message."
                />
                <Button size="xl" disabled={form.processing}>
                    {form.processing && <Spinner />}
                    Send test · {formatNaira(test.kobo)}
                </Button>
            </form>
        </BottomSheet>
    );
}

export default function Review({ draft, people: count, nameless, sender, versions, prices, corporateSender, quote, balanceKobo, shortfallKobo, movedTo, test }) {
    const { errors } = usePage().props;
    const [sending, setSending] = useState(false);
    const short = shortfallKobo > 0;
    const topUpKobo = suggestTopUp(shortfallKobo);
    const pages = quote?.max_pages_per_message ?? 1;
    const problems = Object.entries(errors)
        .filter(([key]) => !['balance', 'dispatch_at', 'recurrence_end_date', 'recurrence_interval', 'phone'].includes(key))
        .map(([, message]) => message);

    const send = () =>
        router.post(campaigns.store().url, { quoted_kobo: quote.total_kobo }, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setSending(true),
            onFinish: () => setSending(false),
        });

    return (
        <PhoneLayout
            title="New campaign"
            back={campaigns.create.message().url}
            className="gap-3.5"
            footer={
                short ? (
                    <>
                        <Button asChild size="xl">
                            <Link href={topUp.create({ query: { amount: topUpKobo, return: 'draft' } }).url}>
                                Top up ₦{number(topUpKobo / 100)} and send
                            </Link>
                        </Button>
                        <Link href={campaigns.create().url} className="flex min-h-11 items-center justify-center text-sm font-bold text-primary underline">
                            Or send to fewer people
                        </Link>
                    </>
                ) : (
                    <>
                        <Button size="xl" onClick={send} disabled={!quote || sending || count === 0}>
                            {sending ? <Spinner /> : draft.dispatch_at ? <Clock /> : <BrandIcon name="send" />}
                            {draft.dispatch_at ? 'Schedule for' : 'Send to'} {people(count)}
                        </Button>
                        {quote && <TestMessage test={test} />}
                    </>
                )
            }
        >
            <Steps current={3} />
            <h2 className="mt-1 text-[22px] font-extrabold">Check and send</h2>
            {problems.length > 0 && (
                <div role="alert" className="rounded-xl bg-danger-bg px-3 py-2.5 text-sm font-semibold text-danger">
                    {problems.map((problem) => <p key={problem}>{problem}</p>)}
                </div>
            )}
            <div className="rounded-2xl border bg-card px-4 py-1">
                <Row label="To" value={people(count)} action={<Edit href={campaigns.create().url} of="who gets it" />} />
                <Row label="From" value={sender} action={<Edit href={campaigns.create.message().url} of="sender" />} />
                <Row
                    label="Message"
                    value={versions
                        ? `${versions} ${versions === 1 ? 'version' : 'versions'} · ${pages === 1 ? '1 page each' : `up to ${pages} pages`}`
                        : pagesOf(pages)}
                    action={<Edit href={(versions ? campaigns.create.mixer() : campaigns.create.message()).url} of="message" />}
                />
                <Row label="Name" value={draft.name} action={<Name key={draft.name} name={draft.name} />} />
            </div>
            {nameless > 0 && (
                <p className="text-[13px] text-warning">
                    {people(nameless)} {nameless === 1 ? 'has' : 'have'} no name saved, so {'{name}'} will be blank for them.
                </p>
            )}

            <Routes value={draft.route} prices={prices} corporateSender={corporateSender} />
            <When key={draft.dispatch_at} draft={draft} />
            {movedTo && (
                <p role="status" className="rounded-xl bg-muted px-3 py-2.5 text-[13px]">
                    Messages only go out between 8 AM and 8 PM, so this will send{' '}
                    <strong>{formatWhen(movedTo).replace(/^T/, 't')}</strong>.
                </p>
            )}

            {quote && <Cost quote={quote} balanceKobo={balanceKobo} short={short} />}
            {short && (
                <div role="alert" className="flex items-center gap-3 rounded-2xl bg-warning-bg px-3.5 py-3">
                    <Kito pose="running-low" className="w-14" />
                    <div>
                        <p className="text-[15px] font-bold tabular-nums">Your wallet is {formatNaira(shortfallKobo)} short</p>
                        <p className="text-[13px] text-warning">
                            Top up and we'll bring you right back here, with everything as you left it.
                        </p>
                    </div>
                </div>
            )}
        </PhoneLayout>
    );
}
