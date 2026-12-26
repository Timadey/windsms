import { Code } from '@/components/docs/code';
import { C, H2, List, Note, P, Terms, To } from '@/components/docs/prose';
import Reference from '@/components/docs/reference';
import { verifyExamples } from '@/components/docs/verify-examples';
import SiteLayout from '@/layouts/site-layout';
import { examples } from '@/lib/api-examples';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { formatNaira } from '../../lib/money.js';

const eventMeanings = {
    'message.sent': 'The network has the message. We are waiting to hear if it arrived.',
    'message.delivered': 'It reached the phone, and you were charged.',
    'message.undelivered': 'The network could not deliver it, and you were refunded.',
    'message.failed': 'It could not be sent, and you were refunded.',
    'message.unconfirmed': 'No final report came within 72 hours. You were charged.',
    'sender_id.approved': 'One of your sender IDs was approved, or approved for the corporate route as well.',
    'sender_id.rejected': 'One of your sender IDs was not approved. The reason is in rejection_reason.',
    'balance.low': 'Your balance fell below the alert level you set in your wallet.',
    'wallet.frozen': 'Sending is paused while a payment dispute is looked at.',
    'wallet.unfrozen': 'Sending is back on.',
};

const statuses = [
    ['queued', 'Waiting to go out.', 'Held'],
    ['sending', 'On its way to the network.', 'Held'],
    ['sent', 'The network has it. Waiting for a delivery report.', 'Held'],
    ['delivered', 'It reached the phone.', 'Charged'],
    ['undelivered', 'The network gave up: phone off for days, Do Not Disturb, or a number not in use.', 'Refunded'],
    ['failed', 'It could not be sent.', 'Refunded'],
    ['unconfirmed', 'No final report within 72 hours.', 'Charged'],
];

const firstSend = { to: '08031234567', text: 'Hello from my app' };

const pages = {
    quickstart: ['Quickstart', ({ apiUrl }) => (
        <>
            <P>Send your first SMS in about five minutes. Nothing here costs money: test keys never send a real message.</P>
            <H2>1. Make a test key</H2>
            <P>
                Sign in, open <Link href="/developers" className="font-semibold text-primary underline">Developers</Link> and make a test key. Copy it straight away, because we only show it once.
            </P>
            <H2>2. Send a message</H2>
            <P>Put your key in place of <C>wsk_test_your_key</C>.</P>
            <Code tabs={examples({ method: 'POST', url: `${apiUrl}/messages`, body: firstSend, idempotencyKey: 'my-first-message' })} />
            <P>The answer has an id for the send and one for each message. <C>queued</C> means we have it.</P>
            <H2>3. See what became of it</H2>
            <P>Ask for the message with its id. A test message is delivered after 10 to 40 seconds.</P>
            <Code tabs={examples({ method: 'GET', url: `${apiUrl}/messages/msg_...` })} />
            <P>Better still, add a <To page="webhooks">webhook</To> and we will tell you the moment it changes.</P>
            <H2>4. Go live</H2>
            <List items={[
                <>Request a <To page="sender-ids">sender ID</To>, the name people see on your messages. It takes 24 to 72 hours.</>,
                'Top up your wallet.',
                <>Make a live key and use it in place of the test one. Nothing else changes.</>,
            ]} />
        </>
    )],
    authentication: ['Authentication and keys', ({ apiUrl }) => (
        <>
            <P>Send your key with every request, in a header:</P>
            <Code title="Header" code="Authorization: Bearer wsk_test_your_key" />
            <P>The base address is <C>{apiUrl}</C>. Requests and answers are JSON, times are in UTC, and money is in whole kobo.</P>
            <H2>Two kinds of key</H2>
            <Terms rows={[
                ['wsk_test_...', <>For building. Never sends a real message and never touches your wallet. See <To page="test-mode">test mode</To>.</>],
                ['wsk_live_...', 'Sends real messages and spends real money.'],
            ]} />
            <P>Test and live messages never mix: a test key cannot see live messages, or the other way round.</P>
            <H2>Keep live keys safe</H2>
            <List items={[
                'Keep them on your server, in an environment variable. Never in a web page, a mobile app or a public repository.',
                'We refuse live keys sent from a browser, and any key put in a web address.',
                'Give each server its own key, so you can revoke one without stopping the others. You can have 10.',
                'If a key may have leaked, revoke it on the Developers page. It stops working at once.',
            ]} />
            <P>You can go live straight away. In the 24 hours after you make your first live key you can send up to 10,000 live messages through the API; after that there is no such limit. If you need more sooner, contact support.</P>
        </>
    )],
    'test-mode': ['Test mode', () => (
        <>
            <P>A test key goes through everything a live one does, except that nothing reaches a phone and no money moves. The answer still shows what the message would have cost.</P>
            <H2>Numbers that behave in a special way</H2>
            <Terms rows={[
                ['Ends in 99', <>The phone is off: <C>undelivered</C> with <C>phone_off</C>.</>, 'such as 08031234599'],
                ['Ends in 88', <>On Do Not Disturb: <C>undelivered</C> with <C>dnd</C> on promotional, <C>delivered</C> on corporate.</>, 'such as 08031234588'],
                ['Anything else', <>Goes to <C>delivered</C> after 10 to 40 seconds.</>],
            ]} />
            <H2>What is different from live</H2>
            <List items={[
                'Sender IDs still waiting for approval work, on both routes. You can also leave from out.',
                'Promotional messages go at once, whatever the time.',
                'Events go to your test webhook endpoints.',
                'The daily limits do not count test messages. The rate limits do.',
                'Requesting a sender ID is always real, even with a test key.',
            ]} />
        </>
    )],
    'phone-numbers': ['Phone numbers', () => (
        <>
            <P>We take Nigerian mobile numbers however people write them, and always answer with the full international form, <C>+2348031234567</C>.</P>
            <Terms rows={['08031234567', '8031234567', '2348031234567', '+234 803 123 4567', '+234 (0) 803 123 4567', '002348031234567'].map((n) => [n, <C key={n}>+2348031234567</C>])} />
            <H2>Numbers that are wrong</H2>
            <P>If any number is wrong, nothing is sent. The answer is <C>invalid_phone_number</C>, with every bad number, its place in your list and one of these reasons:</P>
            <Terms rows={[
                ['too_short', 'Digits are missing.'],
                ['too_long', 'There are too many digits.'],
                ['foreign', 'It has another country’s code. We only send to Nigeria.'],
                ['not_mobile', 'It is not a mobile number, such as a landline.'],
            ]} />
            <P>To send to the good ones anyway, add <C>&quot;skip_invalid&quot;: true</C>. The bad ones come back under <C>skipped</C>. A number that is in the list twice gets the message once.</P>
        </>
    )],
    pricing: ['Pricing and refunds', ({ prices }) => (
        <>
            <P>You pay for each page, to each person. These are the prices now, and <C>GET /v1/pricing</C> always has the latest.</P>
            <Terms rows={[
                ['promotional', prices.promotional ? `${formatNaira(prices.promotional)} a page` : 'Not open yet', 'offers and news. The dashboard calls it Offers and news'],
                ['corporate', prices.corporate ? `${formatNaira(prices.corporate)} a page` : 'Not open yet', 'login codes, receipts and alerts, not adverts. Also reaches Do Not Disturb. The dashboard calls it Important updates'],
            ]} />
            <H2>Pages</H2>
            <P>A plain message fits 160 characters on one page, or 153 on each of several. With any character outside the basic set, such as ₦, emoji or ẹ, it is 70, or 67 on each of several. A message can have up to 3 pages.</P>
            <P>Not sure? <C>POST /v1/messages/estimate</C> takes the same body as a send and tells you the pages and the cost.</P>
            <H2>When you are charged</H2>
            <P>The full cost is set aside when you send. Each message is then charged or refunded once we know what became of it.</P>
            <Terms rows={statuses.map(([status, meaning, money]) => [status, meaning, money])} />
            <Note>A message with no final report after 72 hours is charged, because the network took it and may well have delivered it.</Note>
            <H2>Night time</H2>
            <P>Promotional messages sent between 8pm and 8am Lagos time wait until 8am. Until then they are <C>queued</C>, with the time in <C>scheduled_for</C>. Corporate messages always go at once.</P>
        </>
    )],
    'sender-ids': ['Sender IDs', () => (
        <>
            <P>A sender ID is the name people see instead of a number: up to 11 letters, numbers and spaces.</P>
            <List items={[
                'Request one in your dashboard, or with POST /v1/sender-ids. We check it with the networks in 24 to 72 hours.',
                'The corporate route needs an extra approval. Until then you get sender_id_not_corporate.',
                'If promotional messages have a shared name, you can leave from out. shared_sender_id in GET /v1/sender-ids tells you what it is, or null if you need your own.',
                'Names that look like a bank, a network or another well-known brand cannot be requested. If the brand is yours, contact support.',
            ]} />
            <P>You hear the result by email, and by webhook as <C>sender_id.approved</C> or <C>sender_id.rejected</C>.</P>
        </>
    )],
    webhooks: ['Webhooks', ({ eventTypes }) => (
        <>
            <P>Give us an address on your server and we will send it an event whenever something changes, so you do not have to keep asking. Add one on the Developers page or with the API. Live addresses must use https.</P>
            <H2>Events</H2>
            <Terms rows={eventTypes.map((type) => [type, eventMeanings[type]])} />
            <H2>What arrives</H2>
            <P><C>data</C> is the whole message, sender ID or balance, as the API would show it at that moment.</P>
            <Code title="POST to your address" code={`webhook-id: evt_01JG7Z9AB3D5F7H9J1K3M5N7PQ
webhook-timestamp: 1767105118
webhook-signature: v1,K5oZfzN95Z9UVu1EsfQmfVNQhnkZ2pj9o9NDN/H/pI4=

{
  "id": "evt_01JG7Z9AB3D5F7H9J1K3M5N7PQ",
  "type": "message.delivered",
  "mode": "live",
  "created_at": "2026-12-26T14:31:58Z",
  "data": {
    "object": "message",
    "id": "msg_01JG7Z4RD6N5W8Z3J9M4P7QASV",
    "status": "delivered",
    "reference": "order-1042"
  }
}`} />
            <H2>Check that it is from us</H2>
            <P>Anyone can post to your address, so check the signature before you trust an event. Use the endpoint’s secret, which starts with <C>whsec_</C>. We follow <a href="https://www.standardwebhooks.com" className="font-semibold text-primary underline">Standard Webhooks</a>, so its ready-made libraries work too.</P>
            <Code tabs={verifyExamples} />
            <H2>Answer quickly</H2>
            <List items={[
                'Answer with any 2xx status within 10 seconds. Do slow work afterwards.',
                'If you do not, we try again after 5 seconds, 5 minutes, 30 minutes, 2 hours, 5 hours, 10 hours and 10 hours.',
                'The same event can arrive twice. Remember webhook-id and skip ones you have seen.',
                'Events can arrive out of order. Once a message is delivered, undelivered, failed or unconfirmed, ignore a late message.sent.',
                'We do not follow redirects, and only call public addresses on the normal web ports.',
                'After 5 days of nothing but failures we switch the endpoint off and email you.',
            ]} />
        </>
    )],
    errors: ['Errors', ({ errors }) => (
        <>
            <P>Every error has the same shape. Use <C>code</C> in your program, as it never changes. <C>message</C> is for people and may be reworded.</P>
            <Code title="422" code={`{
  "error": {
    "type": "invalid_request_error",
    "code": "invalid_phone_number",
    "message": "0803123 is too short to be a Nigerian mobile number.",
    "param": "to[1]",
    "doc_url": "...",
    "request_id": "req_01JG7Z5TF8Q7Y0B5MBP6R9SCVX"
  }
}`} />
            <P>Give us the <C>request_id</C> if you ask for help. It is also in the <C>X-Request-Id</C> header of every answer, and in the request log on the Developers page.</P>
            <H2>All codes</H2>
            <Terms rows={errors.map((error) => [error.code, error.meaning, `${error.status} ${error.type}`, error.code])} />
        </>
    )],
    'rate-limits': ['Rate limits', () => (
        <>
            <P>Limits are for your whole account, so more keys do not raise them.</P>
            <Terms rows={[
                ['POST /messages', '10 a second and 600 a minute. Each can hold up to 1,000 numbers.'],
                ['POST /messages/estimate', '20 a second.'],
                ['Everything else', '20 a second.'],
            ]} />
            <P>Every answer says where you stand in <C>RateLimit-Limit</C>, <C>RateLimit-Remaining</C> and <C>RateLimit-Reset</C>, in seconds. Over the limit you get <C>429</C>; wait for the seconds in <C>Retry-After</C>.</P>
            <H2>Daily limits</H2>
            <List items={[
                'One number can get 10 messages a day from you, counting ones sent from your dashboard, but not campaigns.',
                'New accounts can send 10,000 live API messages in the 24 hours after making their first live key. After that there is no such limit.',
            ]} />
        </>
    )],
    idempotency: ['Sending safely', ({ apiUrl }) => (
        <>
            <P>If your connection drops, you cannot tell whether a message went out. Send an <C>Idempotency-Key</C> with each request, and it is safe to try again: the same key never sends or charges twice.</P>
            <Code tabs={examples({ method: 'POST', url: `${apiUrl}/messages`, body: firstSend, idempotencyKey: 'order-1042-shipped' })} />
            <List items={[
                'Use something that belongs to this one message, such as your order number and what happened to it.',
                'The same key and the same body within 24 hours gets the first answer again, with Idempotent-Replayed: true.',
                'The same key with a different body is refused with idempotency_key_reused.',
                'If the first request is still running you get idempotency_key_in_use. Try again in a second.',
                'A request we refused changed nothing, so you can fix it and use the same key again.',
            ]} />
        </>
    )],
    reference: ['API reference', ({ reference, apiUrl }) => <Reference groups={reference} apiUrl={apiUrl} />],
    changelog: ['Changelog', () => (
        <>
            <P>Within version 1 we only add things: new endpoints, fields, events and error codes. Make sure your program ignores ones it does not know. Anything else would be a new version, with at least six months’ notice.</P>
            <H2>December 2026</H2>
            <P>The first version: messages, balance, prices, sender IDs and webhooks.</P>
        </>
    )],
};

export default function Docs({ page, ...props }) {
    const [title, Content] = pages[page];
    const menu = useRef(null);

    // On a phone the menu is one long line, so bring the current page into view.
    useEffect(() => {
        const current = menu.current?.querySelector('[aria-current]');
        if (current) menu.current.scrollLeft = current.offsetLeft - menu.current.offsetLeft - 20;
    }, [page]);

    return (
        <SiteLayout title={`${title} · API docs`} heading={title} lead="windsms for developers" description={`${title}. How to send SMS in Nigeria from your own app or website with the windsms API.`} className="md:flex-row md:gap-10">
            <nav ref={menu} aria-label="Docs" className="-mx-5 flex shrink-0 overflow-x-auto px-5 md:mx-0 md:w-48 md:flex-col md:self-start md:overflow-visible md:px-0">
                {Object.entries(pages).map(([slug, [name]]) => (
                    <Link
                        key={slug}
                        href={slug === 'quickstart' ? '/docs' : `/docs/${slug}`}
                        prefetch
                        aria-current={slug === page ? 'page' : undefined}
                        className={cn('flex min-h-11 items-center rounded-lg px-3 text-sm whitespace-nowrap', slug === page ? 'bg-muted font-bold text-primary' : 'font-semibold text-muted-foreground')}
                    >
                        {name}
                    </Link>
                ))}
            </nav>
            <article className="flex min-w-0 flex-1 flex-col gap-4">
                <Content {...props} />
            </article>
        </SiteLayout>
    );
}
