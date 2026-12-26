import { Code, CopyButton } from '@/components/docs/code';
import BottomSheet from '@/components/phone/bottom-sheet';
import Chip from '@/components/phone/chip';
import Field from '@/components/phone/field';
import Pager from '@/components/phone/pager';
import PasswordField from '@/components/phone/password-field';
import Segmented from '@/components/phone/segmented';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { examples } from '@/lib/api-examples';
import { dashboard } from '@/routes';
import { Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { formatNaira } from '../../lib/money.js';
import { formatTime, formatWhen } from '../../lib/when.js';
import developers from '../../routes/developers/index.ts';

const keep = { preserveScroll: true, preserveState: true };
const count = (number) => number.toLocaleString('en-NG');

function Section({ title, hint, action, children }) {
    return (
        <section className="flex flex-col gap-2.5">
            <div className="flex min-h-11 items-center justify-between gap-3">
                <h2 className="text-lg font-extrabold">{title}</h2>
                {action}
            </div>
            {hint && <p className="-mt-2 text-sm text-muted-foreground">{hint}</p>}
            {children}
        </section>
    );
}

function NewKey({ mode, open, onOpenChange }) {
    const live = mode === 'live';
    const form = useForm({ name: '', mode, password: '' });
    const submit = (e) => {
        e.preventDefault();
        form.transform((data) => ({ ...data, mode }));
        form.post(developers.keys.store().url, {
            preserveScroll: true,
            onSuccess: () => { form.reset(); onOpenChange(false); },
            onError: () => form.setData('password', ''),
        });
    };

    return (
        <BottomSheet open={open} onOpenChange={onOpenChange} title={live ? 'New live key' : 'New test key'}>
            <form onSubmit={submit} className="flex flex-col gap-4 pt-2">
                <Field
                    label="Name"
                    placeholder={live ? 'Online shop' : 'My laptop'}
                    autoFocus
                    autoComplete="off"
                    maxLength={60}
                    value={form.data.name}
                    onChange={(e) => form.setData('name', e.target.value)}
                    hint="So you can tell your keys apart."
                    error={form.errors.name}
                />
                {live && (
                    <PasswordField
                        label="Your password"
                        autoComplete="current-password"
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                        hint="Live keys send real messages and spend from your wallet."
                        error={form.errors.password}
                    />
                )}
                <Button size="xl" disabled={form.processing || !form.data.name.trim() || (live && !form.data.password)}>
                    {form.processing && <Spinner />}
                    Make key
                </Button>
            </form>
        </BottomSheet>
    );
}

/** A key or secret, straight after it was made. */
function FreshSecret({ fresh }) {
    const [closed, setClosed] = useState(null);
    const [saved, setSaved] = useState(null);
    const isKey = fresh?.kind === 'key';
    const open = Boolean(fresh) && closed !== fresh.value;
    const done = !isKey || saved === fresh?.value;

    return (
        <BottomSheet open={open} onOpenChange={(next) => !next && done && setClosed(fresh.value)} title={isKey ? 'Copy your key now' : 'Signing secret'}>
            {fresh && (
                <div className="flex flex-col gap-4 pt-2">
                    <p className="text-[15px]">
                        {isKey && 'We cannot show it again. Keep it somewhere safe, like a password manager.'}
                        {fresh.kind === 'secret' && 'Use this to check that events really come from us.'}
                        {fresh.kind === 'rotated' && 'This is the new one. The old one keeps working for 24 hours, so you have time to change it.'}
                    </p>
                    <div className="flex items-center justify-between rounded-xl bg-muted pl-4">
                        <code className="min-w-0 py-3 font-mono text-[13px] break-all">{fresh.value}</code>
                        <CopyButton text={fresh.value} className="text-primary" />
                    </div>
                    {isKey && (
                        <label className="flex min-h-11 items-center gap-3 text-[15px] font-semibold">
                            <input type="checkbox" className="size-5 accent-primary" checked={done} onChange={(e) => setSaved(e.target.checked ? fresh.value : null)} />
                            I have saved it
                        </label>
                    )}
                    <Button size="xl" disabled={!done} onClick={() => setClosed(fresh.value)}>Done</Button>
                </div>
            )}
        </BottomSheet>
    );
}

function EndpointForm({ mode, endpoint, eventTypes, onDone }) {
    const form = useForm({ mode, url: endpoint?.url ?? '', events: endpoint?.events ?? eventTypes });
    const toggle = (type) => form.setData('events', form.data.events.includes(type) ? form.data.events.filter((one) => one !== type) : [...form.data.events, type]);
    const eventError = form.errors.events ?? Object.entries(form.errors).find(([name]) => name.startsWith('events.'))?.[1];
    const submit = (e) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        if (endpoint) {
            form.patch(developers.endpoints.update(endpoint.id).url, options);
        } else {
            form.post(developers.endpoints.store().url, options);
        }
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-4 pt-2">
            <Field
                label="Address on your server"
                type="url"
                inputMode="url"
                autoComplete="off"
                placeholder="https://example.com/hooks/windsms"
                value={form.data.url}
                onChange={(e) => form.setData('url', e.target.value)}
                error={form.errors.url}
            />
            <fieldset>
                <legend className="pb-1 text-[13px] font-semibold text-muted-foreground">Events to send</legend>
                {eventTypes.map((type) => (
                    <label key={type} className="flex min-h-11 items-center gap-3 font-mono text-sm">
                        <input type="checkbox" className="size-5 accent-primary" checked={form.data.events.includes(type)} onChange={() => toggle(type)} />
                        {type}
                    </label>
                ))}
                {eventError && <p role="alert" className="text-xs font-semibold text-danger">{eventError}</p>}
            </fieldset>
            <Button size="xl" disabled={form.processing || !form.data.url.trim() || form.data.events.length === 0}>
                {form.processing && <Spinner />}
                {endpoint ? 'Save' : 'Add endpoint'}
            </Button>
        </form>
    );
}

function Endpoint({ endpoint, mode, eventTypes }) {
    const [editing, setEditing] = useState(false);
    const act = (route) => router.post(route(endpoint.id).url, {}, keep);
    const small = 'min-h-10';

    return (
        <li className="flex flex-col gap-2 border-b py-3 last:border-b-0">
            <div className="flex items-start justify-between gap-3">
                <span className="min-w-0 text-[15px] font-bold wrap-anywhere">{endpoint.url}</span>
                {!endpoint.enabled ? <Chip>Off</Chip> : endpoint.failed_today > 0 ? <Chip tone="red">{count(endpoint.failed_today)} failed today</Chip> : <Chip tone="green">On</Chip>}
            </div>
            <p className="text-[13px] text-muted-foreground">
                {endpoint.events.length === eventTypes.length ? 'All events' : `${endpoint.events.length} of ${eventTypes.length} events`}.{' '}
                {endpoint.last_delivered_at ? `Last delivery ${formatWhen(endpoint.last_delivered_at)}.` : 'Nothing delivered yet.'}
            </p>
            <div className="flex flex-wrap gap-2">
                {endpoint.enabled && <Button variant="outline" size="sm" className={small} onClick={() => act(developers.endpoints.test)}>Send test</Button>}
                <Button variant="outline" size="sm" className={small} onClick={() => setEditing(true)}>Edit</Button>
                <Button variant="outline" size="sm" className={small} onClick={() => act(developers.endpoints.secret)}>Show secret</Button>
            </div>
            <BottomSheet open={editing} onOpenChange={setEditing} title="Edit endpoint">
                <EndpointForm mode={mode} endpoint={endpoint} eventTypes={eventTypes} onDone={() => setEditing(false)} />
                <div className="mt-5 flex flex-col border-t pt-2">
                    {[
                        [endpoint.enabled ? 'Switch off' : 'Switch on', () => router.patch(developers.endpoints.update(endpoint.id).url, { enabled: !endpoint.enabled }, { ...keep, onSuccess: () => setEditing(false) })],
                        ['Change the secret', () => confirm('Make a new signing secret? The old one keeps working for 24 hours.') && router.post(developers.endpoints.rotate(endpoint.id).url, {}, { ...keep, onSuccess: () => setEditing(false) })],
                        ['Delete', () => confirm('Delete this endpoint? Events still on their way to it are dropped.') && router.delete(developers.endpoints.destroy(endpoint.id).url, { preserveScroll: true }), true],
                    ].map(([name, onClick, danger]) => (
                        <button key={name} type="button" onClick={onClick} className={`flex min-h-12 items-center text-left text-[15px] font-bold ${danger ? 'text-danger' : 'text-primary'}`}>{name}</button>
                    ))}
                </div>
            </BottomSheet>
        </li>
    );
}

const deliveryStates = { delivered: ['green', 'Delivered'], failed: ['red', 'Failed'], pending: ['amber', 'Waiting'] };

function Delivery({ delivery }) {
    const [tone, name] = delivery.status === 'pending' && delivery.attempts > 0 ? ['amber', 'Trying again'] : deliveryStates[delivery.status];

    return (
        <li className="border-b last:border-b-0">
            <details>
                <summary className="flex min-h-[56px] cursor-pointer list-none items-center justify-between gap-3 py-2">
                    <span className="min-w-0">
                        <span className="block truncate font-mono text-sm font-bold">{delivery.type}</span>
                        <span className="block text-[13px] text-muted-foreground">{formatWhen(delivery.at)}{delivery.status_code ? `, answered ${delivery.status_code}` : ''}</span>
                    </span>
                    <Chip tone={tone}>{name}</Chip>
                </summary>
                <div className="flex flex-col gap-2 pb-4 text-sm">
                    <p className="text-muted-foreground wrap-anywhere">
                        {delivery.url}. {delivery.attempts} {delivery.attempts === 1 ? 'try' : 'tries'}
                        {delivery.ms !== null && `, the last took ${count(delivery.ms)} ms`}.
                        {delivery.next_at && ` Next try ${formatWhen(delivery.next_at)}.`}
                    </p>
                    {delivery.response && <Code title="Their answer" code={delivery.response} />}
                    <Button variant="outline" size="sm" className="min-h-10 self-start" onClick={() => router.post(developers.deliveries.resend(delivery.id).url, {}, keep)}>Send again</Button>
                </div>
            </details>
        </li>
    );
}

export default function Developers({ mode, filters, apiUrl, disabled, keys, endpoints, eventTypes, deliveries, requests, opened, usage, fresh }) {
    const [making, setMaking] = useState(false);
    const [adding, setAdding] = useState(false);
    const [viewing, setViewing] = useState(null);
    const live = mode === 'live';
    const visit = (changes) => {
        const query = { mode, ...(filters.errors ? { errors: 1 } : {}), ...(filters.key ? { key: filters.key } : {}), ...changes };
        router.get(developers.index().url, Object.fromEntries(Object.entries(query).filter(([, value]) => value)), keep);
    };
    const view = (request) => {
        setViewing(request);
        router.reload({ only: ['opened'], data: { open: request.request_id }, preserveUrl: true });
    };
    const bodies = opened?.request_id === viewing?.request_id ? opened : null;
    const untouched = requests.data.length === 0 && !filters.errors && !filters.key && requests.current_page === 1;
    const sample = examples({
        method: 'POST',
        url: `${apiUrl}/messages`,
        body: { to: '08031234567', text: 'Hello from my app' },
        key: fresh?.kind === 'key' ? fresh.value : `wsk_${mode}_your_key`,
        idempotencyKey: 'my-first-message',
    });

    return (
        <PhoneLayout title="Developers" back={dashboard().url} className="gap-7" action={<a href="/docs" className="flex min-h-11 items-center px-3 text-sm font-bold text-primary">Read the docs</a>}>
            <div className="flex flex-col gap-2">
                <Segmented label="Mode" value={mode} onChange={(value) => router.get(developers.index().url, { mode: value }, { preserveScroll: true })} options={[{ value: 'test', name: 'Test' }, { value: 'live', name: 'Live' }]} />
                <p className="text-sm text-muted-foreground">{live ? 'Live keys send real messages and spend from your wallet.' : 'Test keys never send a real message or touch your wallet.'}</p>
                {disabled && <p role="alert" className="rounded-xl bg-danger-bg px-4 py-3 text-sm font-semibold text-danger">The API is switched off for your account. Please contact support.</p>}
            </div>

            {usage && (
                <dl className="grid grid-cols-2 gap-3">
                    {[['Today', usage.today], ['This month', usage.month]].map(([name, { messages, kobo }]) => (
                        <div key={name} className="rounded-2xl border bg-card p-4">
                            <dt className="text-[13px] font-semibold text-muted-foreground">{name}</dt>
                            <dd>
                                <span className="block font-display text-2xl font-extrabold tabular-nums">{formatNaira(kobo)}</span>
                                <span className="text-[13px] text-muted-foreground">{count(messages)} {messages === 1 ? 'message' : 'messages'}</span>
                            </dd>
                        </div>
                    ))}
                </dl>
            )}

            <Section
                title="API keys"
                action={keys.length > 0 && <Button variant="outline" size="sm" className="min-h-10" onClick={() => setMaking(true)}><Plus /> New key</Button>}
            >
                {keys.length === 0 ? (
                    <div className="flex flex-col items-start gap-3 rounded-2xl bg-muted p-4">
                        <p className="text-[15px]">{live ? 'Make a live key when your test messages work.' : 'Send SMS from your own app or website. Start with a test key: it is free, and nothing reaches a real phone.'}</p>
                        <Button onClick={() => setMaking(true)}><Plus /> {live ? 'Make a live key' : 'Make a test key'}</Button>
                    </div>
                ) : (
                    <ul>
                        {keys.map((key) => (
                            <li key={key.id} className="flex items-center justify-between gap-3 border-b py-3 last:border-b-0">
                                <span className="min-w-0">
                                    <span className="block text-[15px] font-bold wrap-anywhere">{key.name}</span>
                                    <span className="block font-mono text-[13px] text-muted-foreground">{key.label}</span>
                                    <span className="block text-[13px] text-muted-foreground wrap-anywhere">
                                        {key.last_used_at ? `Used ${formatWhen(key.last_used_at)} from ${key.last_ip}` : `Made ${formatWhen(key.created_at)}, not used yet`}
                                    </span>
                                </span>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    className="min-h-10"
                                    onClick={() => confirm(`Revoke "${key.name}"? Anything using it stops working at once.`) && router.delete(developers.keys.destroy(key.id).url, keep)}
                                >
                                    Revoke
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </Section>

            {keys.length > 0 && untouched && (
                <Section title="Send your first message" hint={fresh?.kind === 'key' ? 'Your new key is already in it.' : 'Put your key in, run it, and it appears in the request log below.'}>
                    <Code tabs={sample} />
                </Section>
            )}

            <Section
                title="Webhooks"
                hint="We tell your server when a message is delivered or fails."
                action={endpoints.length > 0 && <Button variant="outline" size="sm" className="min-h-10" onClick={() => setAdding(true)}><Plus /> Add</Button>}
            >
                {endpoints.length === 0 ? (
                    <Button variant="outline" className="self-start" onClick={() => setAdding(true)}><Plus /> Add an endpoint</Button>
                ) : (
                    <ul>{endpoints.map((endpoint) => <Endpoint key={endpoint.id} endpoint={endpoint} mode={mode} eventTypes={eventTypes} />)}</ul>
                )}
                {deliveries.length > 0 && (
                    <div className="pt-2">
                        <h3 className="text-[13px] font-semibold text-muted-foreground">Latest deliveries</h3>
                        <ul>{deliveries.map((delivery) => <Delivery key={delivery.id} delivery={delivery} />)}</ul>
                    </div>
                )}
            </Section>

            <Section title="Request log" hint="The last 30 days. Phone numbers are masked, and full requests are kept for 7 days.">
                {!untouched && (
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant={filters.errors ? 'default' : 'outline'} size="sm" className="min-h-10" aria-pressed={filters.errors} onClick={() => visit({ errors: filters.errors ? null : 1 })}>Errors only</Button>
                        {keys.length > 1 && (
                            <select
                                aria-label="Key"
                                value={filters.key ?? ''}
                                onChange={(e) => visit({ key: e.target.value })}
                                className="h-10 max-w-48 rounded-lg border bg-card px-3 text-sm font-semibold"
                            >
                                <option value="">All keys</option>
                                {keys.map((key) => <option key={key.id} value={key.id}>{key.name}</option>)}
                            </select>
                        )}
                    </div>
                )}
                {requests.data.length === 0 && <p className="text-sm text-muted-foreground">{untouched ? 'No requests yet.' : 'Nothing matches.'}</p>}
                <ul>
                    {requests.data.map((request) => (
                        <li key={request.request_id} className="border-b last:border-b-0">
                            <button type="button" onClick={() => view(request)} className="flex min-h-[56px] w-full items-center justify-between gap-3 py-2 text-left">
                                <span className="min-w-0">
                                    <span className="block truncate font-mono text-sm font-bold">{request.method} {request.path}</span>
                                    <span className="block text-[13px] text-muted-foreground">{formatWhen(request.at)}, {request.key}</span>
                                </span>
                                <Chip tone={request.status < 400 ? 'green' : 'red'}>{request.status}</Chip>
                            </button>
                        </li>
                    ))}
                </ul>
                <Pager page={requests} />
            </Section>

            <NewKey mode={mode} open={making} onOpenChange={setMaking} />
            <FreshSecret fresh={fresh} />
            <BottomSheet open={adding} onOpenChange={setAdding} title={`New ${mode} endpoint`}>
                <EndpointForm key={mode} mode={mode} eventTypes={eventTypes} onDone={() => setAdding(false)} />
            </BottomSheet>
            <BottomSheet open={Boolean(viewing)} onOpenChange={(next) => !next && setViewing(null)} title="Request">
                {viewing && (
                    <div className="flex flex-col gap-3 pt-1 text-sm">
                        <p className="font-mono font-bold wrap-anywhere">{viewing.method} {viewing.path}</p>
                        <p className="text-muted-foreground wrap-anywhere">
                            Answered {viewing.status} in {count(viewing.ms)} ms. {formatWhen(viewing.at)}{formatWhen(viewing.at).includes(':') ? '' : `, ${formatTime(viewing.at)}`}, with {viewing.key}, from {viewing.ip}.
                            <span className="block font-mono text-[13px]">{viewing.request_id}</span>
                        </p>
                        {!bodies && <Spinner />}
                        {bodies?.request_body && <Code title="Request" code={bodies.request_body} />}
                        {bodies?.response_body && <Code title="Answer" code={bodies.response_body} />}
                        {bodies && !bodies.response_body && <p className="text-muted-foreground">The details are only kept for 7 days.</p>}
                    </div>
                )}
            </BottomSheet>
            <p className="text-sm text-muted-foreground">Need help? <Link href="/docs" className="font-semibold text-primary underline">The docs</Link> have examples in four languages.</p>
        </PhoneLayout>
    );
}
