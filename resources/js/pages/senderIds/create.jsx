import Field from '@/components/phone/field';
import TextArea from '@/components/phone/text-area';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { useForm, usePage } from '@inertiajs/react';
import senderIds from '../../routes/sender-ids/index.ts';

const suggestion = (business) => (business ?? '').replace(/[^a-zA-Z0-9]/g, '').slice(0, 11);

export default function RequestSenderId() {
    const { user } = usePage().props.auth;
    const form = useForm({ sender_id: '', purpose: '' });
    const { sender_id: name, purpose } = form.data;
    const idea = suggestion(user.business_name);

    const submit = (e) => {
        e.preventDefault();
        form.post(senderIds.store().url);
    };

    return (
        <PhoneLayout
            title="Request a sender ID"
            back={senderIds.index().url}
            className="gap-4"
            footer={
                <Button size="xl" form="request" disabled={form.processing || !name.trim() || !purpose.trim()}>
                    {form.processing && <Spinner />}
                    Send request
                </Button>
            }
        >
            <form id="request" onSubmit={submit} className="flex flex-col gap-4">
                <Field
                    label="Name your customers will see"
                    autoFocus
                    autoComplete="off"
                    maxLength={11}
                    placeholder={idea || 'BisiBakes'}
                    value={name}
                    onChange={(e) => form.setData('sender_id', e.target.value.replace(/[^a-zA-Z0-9 ]/g, ''))}
                    hint="Up to 11 letters and numbers. Names that match your business are approved faster."
                    error={form.errors.sender_id}
                    suffix={<span className="pr-3 text-xs text-muted-foreground tabular-nums">{name.length}/11</span>}
                />
                {!name && idea && (
                    <button
                        type="button"
                        onClick={() => form.setData('sender_id', idea)}
                        className="-mt-2 flex min-h-11 items-center self-start text-sm font-bold text-primary"
                    >
                        Use {idea}
                    </button>
                )}

                <div className="rounded-2xl bg-muted p-4" aria-hidden="true">
                    <p className="text-xs text-muted-foreground">How it shows on their phone</p>
                    <p className="mt-1 text-[15px] font-bold">{name || idea || 'BisiBakes'}</p>
                    <p className="mt-1.5 max-w-[260px] rounded-2xl rounded-tl bg-card px-3 py-2.5 text-[13px]">
                        Hi Ada, your order is ready. Thank you!
                    </p>
                </div>

                <TextArea
                    label="What will you use it for?"
                    rows={4}
                    maxLength={500}
                    placeholder="Offers and order updates for customers of our bakery in Bodija"
                    value={purpose}
                    onChange={(e) => form.setData('purpose', e.target.value)}
                    hint="Say what your business does and who you'll message."
                    error={form.errors.purpose}
                />
                <p className="text-sm text-muted-foreground">
                    We check every name with the networks, which takes 24 to 72 hours. We'll email you either way.
                </p>
            </form>
        </PhoneLayout>
    );
}
