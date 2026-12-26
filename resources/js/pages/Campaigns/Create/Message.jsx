import Kito from '@/components/kito';
import SenderPicker from '@/components/phone/sender-picker';
import Steps from '@/components/phone/steps';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { cn } from '@/lib/utils';
import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import { countSmsParts, isGsm } from '../../../lib/sms.js';
import campaigns from '../../../routes/campaigns/index.ts';

const MAX_PAGES = 3;

function lengthHint(message, pages) {
    if (pages > MAX_PAGES) return ['text-danger font-semibold', `Too long. The most is ${MAX_PAGES} pages.`];
    if (!isGsm(message)) return ['text-warning', 'Emoji and some special letters cut a page to 70 characters.'];
    if (pages > 1) return ['text-warning', `This is ${pages} pages, so it costs ${pages === 2 ? 'double' : 'three times as much'}.`];
    return ['text-muted-foreground', 'Over 160 characters makes it 2 pages and doubles the cost.'];
}

export default function Message({ message, senderId, senderIds, sharedSender, versions, nameless }) {
    const form = useForm({ message, sender_id: senderId });
    const box = useRef(null);
    const text = form.data.message;
    const pages = countSmsParts(text);
    const ready = text.trim() !== '' && pages <= MAX_PAGES;
    const kept = text === message ? versions : 0;
    const [tone, hint] = lengthHint(text, pages);

    const go = (next) => {
        form.transform((data) => ({ ...data, next }));
        form.put(campaigns.create.message.save().url);
    };
    const insertName = () => {
        const { selectionStart: start, selectionEnd: end } = box.current;
        form.setData('message', `${text.slice(0, start)}{name}${text.slice(end)}`);
        requestAnimationFrame(() => {
            box.current.focus();
            box.current.setSelectionRange(start + 6, start + 6);
        });
    };

    return (
        <PhoneLayout
            title="New campaign"
            back={campaigns.create().url}
            className="gap-3.5"
            footer={
                <Button size="xl" variant={kept ? 'default' : 'outline'} disabled={!ready || form.processing} onClick={() => go('review')}>
                    {form.processing && <Spinner />}
                    {kept ? 'Next: review' : 'Skip mixing, review'}
                </Button>
            }
        >
            <Steps current={2} />
            <SenderPicker
                senderIds={senderIds}
                sharedSender={sharedSender}
                value={form.data.sender_id}
                onChange={(value) => form.setData('sender_id', value)}
                error={form.errors.sender_id}
            />

            <div className="flex flex-col gap-1.5">
                <label htmlFor="message" className="text-[13px] font-semibold text-muted-foreground">Message</label>
                <div className="overflow-hidden rounded-xl border-[1.5px] border-input bg-card focus-within:border-primary">
                    <textarea
                        id="message"
                        ref={box}
                        rows={5}
                        value={text}
                        onChange={(e) => form.setData('message', e.target.value)}
                        placeholder="Hi {name}, …"
                        aria-describedby="message-hint"
                        className="block field-sizing-content min-h-32 w-full resize-none bg-transparent p-3 text-base outline-none placeholder:text-muted-foreground"
                    />
                    <div className="flex items-center justify-between border-t p-2">
                        <button
                            type="button"
                            onClick={insertName}
                            className="relative flex min-h-9 items-center gap-1.5 rounded-lg bg-muted px-2.5 text-[13px] font-bold text-primary after:absolute after:-inset-1"
                        >
                            <Plus className="size-4" />
                            Customer name
                        </button>
                        <span className="text-xs text-muted-foreground tabular-nums">
                            {text.length} {text.length === 1 ? 'character' : 'characters'} · {pages} {pages === 1 ? 'page' : 'pages'}
                        </span>
                    </div>
                </div>
                <p id="message-hint" className={cn('text-xs', tone)}>{form.errors.message ?? hint}</p>
                {nameless > 0 && /\{(first_|last_)?name\}/i.test(text) && (
                    <p className="text-xs text-warning">
                        {nameless.toLocaleString()} of these people {nameless === 1 ? 'has' : 'have'} no name saved, so theirs will be blank.
                    </p>
                )}
            </div>

            <section className="flex flex-col gap-3 rounded-2xl bg-panel p-4 text-white">
                <div className="flex items-start gap-3">
                    <Kito pose="mixing" onBlue className="w-10" />
                    <div>
                        <h2 className="text-lg leading-snug font-extrabold">
                            {kept ? `${kept} ${kept === 1 ? 'version' : 'versions'} ready` : 'Mix it with AI'}
                        </h2>
                        <p className="text-[13px] text-field">
                            {kept
                                ? 'Each customer gets one of them, picked at random.'
                                : 'Get fresh versions of your message, so each customer gets one that reads a little differently.'}
                        </p>
                    </div>
                </div>
                <Button size="xl" variant="onBlue" disabled={!ready || form.processing} onClick={() => go('mixer')}>
                    {kept ? 'See the versions' : 'Mix my message'}
                </Button>
            </section>
        </PhoneLayout>
    );
}
