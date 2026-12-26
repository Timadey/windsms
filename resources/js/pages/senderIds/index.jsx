import Kito from '@/components/kito';
import Chip from '@/components/phone/chip';
import Pager from '@/components/phone/pager';
import { Button } from '@/components/ui/button';
import PhoneLayout from '@/layouts/phone-layout';
import { dashboard } from '@/routes';
import { Link } from '@inertiajs/react';
import { ChevronRight, Plus } from 'lucide-react';
import { senderStates } from '../../lib/sender-states.js';
import { formatDay } from '../../lib/when.js';
import { routeNames } from '../../lib/routes.js';
import senderIdRoutes from '../../routes/sender-ids/index.ts';

export default function SenderIds({ senderIds }) {
    const empty = senderIds.data.length === 0;

    return (
        <PhoneLayout
            title="Sender IDs"
            back={dashboard().url}
            footer={
                !empty && (
                    <Button asChild size="xl">
                        <Link href={senderIdRoutes.create().url} prefetch>
                            <Plus />
                            Request a sender ID
                        </Link>
                    </Button>
                )
            }
        >
            {empty ? (
                <div className="flex flex-1 flex-col items-center justify-center gap-3 py-8 text-center">
                    <Kito pose="personal" className="w-28" />
                    <h2 className="text-xl font-extrabold">Put your name on it</h2>
                    <p className="max-w-[300px] text-sm text-muted-foreground">
                        A sender ID is the name your customers see instead of a number, like BisiBakes. We get it
                        approved in 24 to 72 hours.
                    </p>
                    <Button asChild size="xl">
                        <Link href={senderIdRoutes.create().url} prefetch>Request a sender ID</Link>
                    </Button>
                </div>
            ) : (
                <>
                    <p className="pb-2 text-sm text-muted-foreground">The names your customers see on your messages.</p>
                    <ul>
                        {senderIds.data.map((sender) => {
                            const state = senderStates[sender.status];
                            return (
                                <li key={sender.id} className="border-b">
                                    <Link href={senderIdRoutes.show(sender.id).url} prefetch className="flex min-h-[64px] items-center gap-2.5 py-2.5">
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-base font-bold">{sender.sender_id}</span>
                                            <span className="block text-[13px] text-muted-foreground">
                                                {sender.corporate_approved_at ? `${routeNames.promotional}, ${routeNames.corporate}` : `Requested ${formatDay(sender.created_at)}`}
                                            </span>
                                        </span>
                                        <Chip tone={state.tone}>{state.label}</Chip>
                                        <ChevronRight className="size-[18px] text-muted-foreground" />
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                    <Pager page={senderIds} />
                </>
            )}
        </PhoneLayout>
    );
}
