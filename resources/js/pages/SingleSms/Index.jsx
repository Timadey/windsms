import Kito from '@/components/kito';
import Chip from '@/components/phone/chip';
import Pager from '@/components/phone/pager';
import { spaced } from '@/components/phone/person-row';
import { Button } from '@/components/ui/button';
import PhoneLayout from '@/layouts/phone-layout';
import { dashboard } from '@/routes';
import { Link } from '@inertiajs/react';
import { formatNaira } from '../../lib/money.js';
import { formatWhen } from '../../lib/when.js';
import singleSms from '../../routes/single-sms/index.ts';

const states = {
    delivered: ['green', 'Delivered'],
    sending: ['blue', 'On its way'],
    checking: ['amber', 'Checking'],
    unconfirmed: ['grey', 'Not confirmed'],
    failed: ['red', 'Failed'],
};

function Message({ message }) {
    const [tone, label] = states[message.state];
    const cost = message.price_kobo ? `${formatNaira(message.price_kobo)}${message.refunded ? ' refunded' : ''}` : null;

    return (
        <li className="border-b">
            <details className="group">
                <summary className="flex min-h-[64px] cursor-pointer list-none items-center gap-2.5 py-2.5 [&::-webkit-details-marker]:hidden">
                    <span className="min-w-0 flex-1">
                        <span className="block truncate text-[15px] font-bold">{message.name || spaced(message.phone)}</span>
                        <span className="block truncate text-[13px] text-muted-foreground group-open:hidden">{message.text}</span>
                    </span>
                    <Chip tone={tone}>{label}</Chip>
                </summary>
                <div className="flex flex-col gap-1.5 pb-3.5">
                    <p className="max-w-[320px] self-start rounded-2xl rounded-tl bg-muted px-3 py-2.5 text-sm wrap-break-word whitespace-pre-wrap">{message.text}</p>
                    <p className="text-[13px] text-muted-foreground tabular-nums">
                        {[message.name && spaced(message.phone), formatWhen(message.at), cost, message.reason].filter(Boolean).join(' · ')}
                    </p>
                </div>
            </details>
        </li>
    );
}

export default function SingleMessages({ messages }) {
    const write = (
        <Button asChild size="xl">
            <Link href={singleSms.create().url} prefetch>Write a message</Link>
        </Button>
    );

    return (
        <PhoneLayout title="Single SMS" back={dashboard().url} footer={messages.data.length > 0 && write}>
            {messages.data.length === 0 ? (
                <div className="flex flex-1 flex-col items-center justify-center gap-3 py-8 text-center">
                    <Kito pose="personal" className="w-28" />
                    <h2 className="text-xl font-extrabold">Just one person?</h2>
                    <p className="max-w-[280px] text-sm text-muted-foreground">
                        Send a quick message to one number, without setting up a campaign.
                    </p>
                    {write}
                </div>
            ) : (
                <>
                    <ul>{messages.data.map((message) => <Message key={message.id} message={message} />)}</ul>
                    <Pager page={messages} />
                </>
            )}
        </PhoneLayout>
    );
}
