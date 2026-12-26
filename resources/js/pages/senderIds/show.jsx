import Kito from '@/components/kito';
import Chip from '@/components/phone/chip';
import { Summary, SummaryRow } from '@/components/phone/summary';
import { Button } from '@/components/ui/button';
import PhoneLayout from '@/layouts/phone-layout';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { senderStates } from '../../lib/sender-states.js';
import { formatWhen } from '../../lib/when.js';
import { routeNames } from '../../lib/routes.js';
import campaigns from '../../routes/campaigns/index.ts';
import senderIds from '../../routes/sender-ids/index.ts';

const news = {
    approved: { pose: 'sent', title: 'Ready to use', text: 'Your campaigns can go out under this name.' },
    pending: { pose: 'waiting', title: 'Being checked', text: 'This takes 24 to 72 hours. We’ll email you as soon as there’s an answer.' },
    rejected: { pose: 'oops', title: 'Not approved', text: 'The networks didn’t accept this name. You can request another one.' },
};

export default function SenderId({ senderId }) {
    const [busy, setBusy] = useState(false);
    const { status } = senderId;
    const { pose, title, text } = news[status];
    const remove = () =>
        confirm(`Delete ${senderId.sender_id}?`) &&
        router.delete(senderIds.destroy(senderId.id).url, { onStart: () => setBusy(true), onFinish: () => setBusy(false) });

    return (
        <PhoneLayout
            title={senderId.sender_id}
            back={senderIds.index().url}
            className="gap-4"
            action={<Chip tone={senderStates[status].tone}>{senderStates[status].label}</Chip>}
            footer={
                status !== 'pending' && (
                    <Button asChild size="xl">
                        {status === 'approved' ? (
                            <Link href={campaigns.create().url}>Start a campaign</Link>
                        ) : (
                            <Link href={senderIds.create().url}>Request another</Link>
                        )}
                    </Button>
                )
            }
        >
            <section className="flex items-center gap-4 rounded-2xl bg-muted p-4">
                <Kito pose={pose} className="w-16" />
                <div>
                    <h2 className="text-lg font-extrabold">{title}</h2>
                    <p className="text-sm text-muted-foreground">{text}</p>
                </div>
            </section>
            {status === 'rejected' && senderId.rejection_reason && (
                <p className="rounded-xl bg-danger-bg px-3.5 py-3 text-sm text-danger">
                    <strong className="block">Reason</strong>
                    {senderId.rejection_reason}
                </p>
            )}
            <Summary>
                {status === 'approved' && (
                    <SummaryRow label="Works on">{senderId.corporate_approved_at ? `${routeNames.promotional}, ${routeNames.corporate}` : routeNames.promotional}</SummaryRow>
                )}
                <SummaryRow label="Requested">{formatWhen(senderId.created_at)}</SummaryRow>
                {senderId.approved_at && <SummaryRow label="Approved">{formatWhen(senderId.approved_at)}</SummaryRow>}
                {senderId.rejected_at && <SummaryRow label="Answered">{formatWhen(senderId.rejected_at)}</SummaryRow>}
            </Summary>
            <section>
                <h2 className="font-sans text-[13px] font-semibold tracking-normal text-muted-foreground">What it's for</h2>
                <p className="mt-1 text-[15px] wrap-break-word whitespace-pre-wrap">{senderId.purpose}</p>
            </section>
            {status !== 'approved' && (
                <button type="button" disabled={busy} onClick={remove} className="min-h-11 self-start text-sm font-bold text-danger">
                    Delete this request
                </button>
            )}
        </PhoneLayout>
    );
}
