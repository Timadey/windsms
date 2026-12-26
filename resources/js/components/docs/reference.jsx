import { Button } from '@/components/ui/button';
import Field from '@/components/phone/field';
import TextArea from '@/components/phone/text-area';
import { examples } from '@/lib/api-examples';
import { cn } from '@/lib/utils';
import { useState } from 'react';
import { Code } from './code';
import { P } from './prose';

const tones = { GET: 'bg-muted text-primary', POST: 'bg-success-bg text-success', PATCH: 'bg-warning-bg text-warning', DELETE: 'bg-danger-bg text-danger' };
const slug = (endpoint) => endpoint.title.toLowerCase().replace(/[^a-z]+/g, '-');
const pretty = (value) => JSON.stringify(value, null, 2);

/** Fill in the path, and add the query parameters that have an example worth showing. */
const address = (endpoint) => endpoint.path.replace(/\{(\w+)\}/g, (_, name) => endpoint.params.path.find((p) => p.name === name)?.example ?? `{${name}}`);
const sample = (endpoint) => {
    const fields = endpoint.params.body.filter((p) => p.example !== null);
    return fields.length ? Object.fromEntries(fields.map((p) => [p.name, p.example])) : null;
};

const Method = ({ children }) => <span className={cn('shrink-0 rounded-md px-2 py-0.5 font-mono text-xs font-bold', tones[children])}>{children}</span>;

function Params({ title, params }) {
    if (params.length === 0) return null;

    return (
        <div>
            <h4 className="pb-1.5 text-[13px] font-semibold text-muted-foreground">{title}</h4>
            <dl className="divide-y rounded-xl border bg-card">
                {params.map((param) => (
                    <div key={param.name} className="px-4 py-3">
                        <dt className="flex flex-wrap items-baseline gap-x-2">
                            <span className="font-mono text-[13px] font-bold">{param.name}</span>
                            <span className="text-xs text-muted-foreground">{param.type.replace('string[]', 'list of strings')}</span>
                            {param.required && <span className="text-xs font-bold text-danger">required</span>}
                        </dt>
                        <dd className="text-[15px] leading-relaxed">{param.description}</dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}

/** Calls the API from this page. Only ever with a test key: live ones are refused in browsers. */
function TryIt({ endpoint, apiKey, onKey }) {
    const hasBody = endpoint.params.body.length > 0;
    const [path, setPath] = useState(address(endpoint));
    const [body, setBody] = useState(hasBody ? pretty(sample(endpoint)) : '');
    const [answer, setAnswer] = useState(null);
    const [busy, setBusy] = useState(false);
    const live = apiKey.trim().startsWith('wsk_live_');

    const send = async (e) => {
        e.preventDefault();
        setBusy(true);
        try {
            const response = await fetch(`/api/v1${path}`, {
                method: endpoint.method,
                headers: { Authorization: `Bearer ${apiKey.trim()}`, Accept: 'application/json', ...(hasBody ? { 'Content-Type': 'application/json' } : {}) },
                body: hasBody ? body : undefined,
                credentials: 'omit',
            });
            setAnswer([`${response.status} ${response.statusText}`.trim(), pretty(await response.json())]);
        } catch {
            setAnswer(['No answer', 'Could not reach the API. Check your connection and try again.']);
        } finally {
            setBusy(false);
        }
    };

    return (
        <form onSubmit={send} className="flex flex-col gap-3 rounded-xl border bg-card p-4">
            <Field
                label="Your test key"
                value={apiKey}
                onChange={(e) => onKey(e.target.value)}
                placeholder="wsk_test_..."
                autoComplete="off"
                spellCheck={false}
                error={live ? 'This is a live key. Never paste one into a web page. Use a test key here.' : null}
                hint="Stays on this page. Test keys never send a real message."
            />
            <Field label="Path" value={path} onChange={(e) => setPath(e.target.value)} spellCheck={false} />
            {hasBody && <TextArea label="Body" value={body} onChange={(e) => setBody(e.target.value)} spellCheck={false} />}
            <Button disabled={busy || live || !apiKey.trim()} className="self-start">{busy ? 'Sending' : 'Send request'}</Button>
            {answer && <Code title={answer[0]} code={answer[1]} />}
        </form>
    );
}

function Endpoint({ endpoint, apiUrl, apiKey, onKey }) {
    const [trying, setTrying] = useState(false);
    const [shown, setShown] = useState(0);
    const response = endpoint.responses[shown];
    const once = endpoint.method === 'POST' && endpoint.path !== '/messages/estimate';

    return (
        <section id={slug(endpoint)} className="flex scroll-mt-6 flex-col gap-4 border-t pt-7">
            <div>
                <h3 className="font-display text-xl font-extrabold">{endpoint.title}</h3>
                <p className="mt-1.5 flex items-center gap-2">
                    <Method>{endpoint.method}</Method>
                    <span className="font-mono text-sm wrap-anywhere">/v1{endpoint.path}</span>
                </p>
            </div>
            {endpoint.description && <P>{endpoint.description}</P>}
            <Params title="In the path" params={endpoint.params.path} />
            <Params title="In the address, after ?" params={endpoint.params.query} />
            <Params title="In the body" params={endpoint.params.body} />
            <Code tabs={examples({ method: endpoint.method, url: apiUrl + address(endpoint), body: sample(endpoint), idempotencyKey: once ? '7d1f3c2e-order-1042' : null })} />
            <div>
                <div className="flex flex-wrap gap-2 pb-2" role="group" aria-label="Example answers">
                    {endpoint.responses.map((one, i) => (
                        <button
                            key={one.status}
                            type="button"
                            aria-pressed={i === shown}
                            onClick={() => setShown(i)}
                            className={cn('min-h-10 rounded-lg px-3 text-[13px] font-bold', i === shown ? 'bg-primary text-primary-foreground' : 'bg-muted text-primary')}
                        >
                            {one.status}{one.description && ` ${one.description}`}
                        </button>
                    ))}
                </div>
                <Code title="Answer" code={pretty(response.body)} />
            </div>
            {trying ? <TryIt endpoint={endpoint} apiKey={apiKey} onKey={onKey} /> : (
                <Button variant="outline" className="self-start" onClick={() => setTrying(true)}>Try it</Button>
            )}
        </section>
    );
}

export default function Reference({ groups, apiUrl }) {
    const [apiKey, setApiKey] = useState('');

    return (
        <>
            <P>
                Every request goes to <span className="font-mono text-sm wrap-anywhere">{apiUrl}</span> with your key in the Authorization header. You can also take the{' '}
                <a href="/docs/openapi.yaml" className="font-semibold text-primary underline">OpenAPI file</a> or the{' '}
                <a href="/docs/collection.json" className="font-semibold text-primary underline">Postman collection</a>.
            </P>
            <nav aria-label="Endpoints" className="grid gap-5 rounded-xl border bg-card p-4 md:grid-cols-2">
                {groups.map((group) => (
                    <div key={group.name}>
                        <h2 className="text-[13px] font-semibold text-muted-foreground">{group.name}</h2>
                        {group.endpoints.map((endpoint) => (
                            <a key={endpoint.title} href={`#${slug(endpoint)}`} className="flex min-h-10 items-center gap-2 text-[15px] font-semibold">
                                <Method>{endpoint.method}</Method>
                                {endpoint.title}
                            </a>
                        ))}
                    </div>
                ))}
            </nav>
            {groups.map((group) => (
                <div key={group.name} className="flex flex-col gap-7 pt-4">
                    <div>
                        <h2 className="font-display text-2xl font-extrabold">{group.name}</h2>
                        <P>{group.description}</P>
                    </div>
                    {group.endpoints.map((endpoint) => <Endpoint key={endpoint.title} endpoint={endpoint} apiUrl={apiUrl} apiKey={apiKey} onKey={setApiKey} />)}
                </div>
            ))}
        </>
    );
}
