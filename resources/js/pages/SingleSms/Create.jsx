import Field, { fieldBox } from '@/components/phone/field';
import { spaced } from '@/components/phone/person-row';
import RouteChoice from '@/components/phone/route-choice';
import Segmented from '@/components/phone/segmented';
import SenderPicker from '@/components/phone/sender-picker';
import TextArea from '@/components/phone/text-area';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { Link, useForm } from '@inertiajs/react';
import axios from 'axios';
import { Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { formatNaira } from '../../lib/money.js';
import { countSmsParts, senderIdsForRoute } from '../../lib/sms.js';
import topUp from '../../routes/billing/top-up/index.ts';
import singleSms from '../../routes/single-sms/index.ts';

function ContactPicker({ chosen, onChoose, error }) {
    const [text, setText] = useState('');
    const [found, setFound] = useState({ for: '', people: [] });
    const query = text.trim();

    useEffect(() => {
        if (!query) return;

        const stop = new AbortController();
        const timer = setTimeout(
            () =>
                axios
                    .get(singleSms.searchSubscribers().url, { params: { query }, signal: stop.signal })
                    .then(({ data }) => setFound({ for: query, people: data }))
                    .catch(() => {}),
            200,
        );
        return () => {
            clearTimeout(timer);
            stop.abort();
        };
    }, [query]);

    if (chosen) {
        return (
            <div className="flex min-h-12 items-center gap-2 rounded-[10px] border-[1.5px] border-primary bg-card pl-3">
                <span className="min-w-0 flex-1 truncate text-[15px] font-bold">
                    {chosen.name || 'No name'} <span className="font-medium text-muted-foreground tabular-nums">{spaced(chosen.phone_number)}</span>
                </span>
                <button type="button" aria-label="Choose someone else" onClick={() => onChoose(null)} className="flex size-11 items-center justify-center">
                    <X className="size-5" />
                </button>
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-1">
            <label className={fieldBox}>
                <span className="sr-only">Search your contacts</span>
                <Search className="ml-3 size-5 text-muted-foreground" />
                <input
                    type="search"
                    autoFocus
                    value={text}
                    placeholder="Name or number"
                    onChange={(e) => setText(e.target.value)}
                    className="h-11 min-w-0 flex-1 bg-transparent px-2.5 text-base outline-none placeholder:text-muted-foreground"
                />
            </label>
            {error && <p role="alert" className="text-xs font-semibold text-danger">{error}</p>}
            {query && (
                <ul className="max-h-60 overflow-y-auto">
                    {found.people.map((person) => (
                        <li key={person.id} className="border-b last:border-b-0">
                            <button type="button" onClick={() => onChoose(person)} className="flex min-h-13 w-full items-center justify-between gap-3 text-left">
                                <span className="truncate text-[15px] font-bold">{person.name || 'No name'}</span>
                                <span className="shrink-0 text-[13px] text-muted-foreground tabular-nums">{spaced(person.phone_number)}</span>
                            </button>
                        </li>
                    ))}
                    {found.for === query && found.people.length === 0 && (
                        <li className="py-3 text-sm text-muted-foreground">Nobody matches “{query}”.</li>
                    )}
                </ul>
            )}
        </div>
    );
}

export default function WriteOne({ senderIds, sharedSender, prices, balanceKobo }) {
    const approved = senderIds.filter((sender) => sender.status === 'approved');
    const corporate = senderIdsForRoute(approved, 'corporate');
    const [person, setPerson] = useState(null);
    const form = useForm({
        route: 'promotional',
        sender_id: approved[0]?.sender_id ?? null,
        recipient_type: 'manual',
        phone_number: '',
        subscriber_id: null,
        message: '',
    });
    const { data, setData, errors } = form;

    const pages = countSmsParts(data.message);
    const price = prices[data.route];
    const cost = price * pages;
    const written = data.message.trim() !== '';
    const short = written && cost > balanceKobo;
    const addressed = data.recipient_type === 'manual' ? data.phone_number.trim() : data.subscriber_id;

    const choosePerson = (next) => {
        setPerson(next);
        setData('subscriber_id', next?.id ?? null);
    };
    const chooseRoute = (route) => {
        const own = senderIdsForRoute(approved, route);
        const keeps = own.some((sender) => sender.sender_id === data.sender_id);
        setData({ ...data, route, sender_id: keeps ? data.sender_id : (own[0]?.sender_id ?? null) });
    };
    const submit = (e) => {
        e.preventDefault();
        form.post(singleSms.store().url);
    };

    return (
        <PhoneLayout
            title="Single SMS"
            back={singleSms.index().url}
            className="gap-4"
            footer={
                <>
                    {errors.balance && <p role="alert" className="text-[13px] font-semibold text-danger">{errors.balance}</p>}
                    <div className="flex items-baseline justify-between gap-3 tabular-nums">
                        <span className="font-bold">{written && price ? formatNaira(cost) : '₦0.00'}</span>
                        <span className="text-xs text-muted-foreground">Wallet {formatNaira(balanceKobo)}</span>
                    </div>
                    {short ? (
                        <Button asChild size="xl"><Link href={topUp.create().url}>Top up to send</Link></Button>
                    ) : (
                        <Button size="xl" form="single" disabled={form.processing || !written || !addressed || !price}>
                            {form.processing && <Spinner />}
                            Send now
                        </Button>
                    )}
                </>
            }
        >
            <form id="single" onSubmit={submit} className="flex flex-col gap-4">
                <div className="flex flex-col gap-2.5">
                    <Segmented
                        label="Who to send to"
                        value={data.recipient_type}
                        onChange={(value) => setData('recipient_type', value)}
                        options={[
                            { value: 'manual', name: 'Type a number' },
                            { value: 'subscriber', name: 'From contacts' },
                        ]}
                    />
                    {data.recipient_type === 'manual' ? (
                        <Field
                            label="Phone number"
                            type="tel"
                            inputMode="tel"
                            placeholder="0803 456 7890"
                            value={data.phone_number}
                            onChange={(e) => setData('phone_number', e.target.value)}
                            error={errors.phone_number}
                        />
                    ) : (
                        <ContactPicker chosen={person} onChoose={choosePerson} error={errors.subscriber_id} />
                    )}
                </div>
                <TextArea
                    label="Message"
                    rows={4}
                    value={data.message}
                    onChange={(e) => setData('message', e.target.value)}
                    error={errors.message}
                    footer={
                        <p className="border-t px-3 py-2 text-right text-xs text-muted-foreground tabular-nums">
                            {data.message.length} {data.message.length === 1 ? 'character' : 'characters'} · {pages} {pages === 1 ? 'page' : 'pages'}
                        </p>
                    }
                />
                <SenderPicker
                    senderIds={data.route === 'corporate' ? corporate : senderIds}
                    sharedSender={data.route === 'corporate' ? null : sharedSender}
                    value={data.sender_id}
                    onChange={(value) => setData('sender_id', value)}
                    error={errors.sender_id}
                />
                <RouteChoice value={data.route} prices={prices} corporateSender={corporate.length > 0} onChange={chooseRoute} />
            </form>
        </PhoneLayout>
    );
}
