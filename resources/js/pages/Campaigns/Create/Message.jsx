import BrandIcon from '@/components/brand-icon';
import Kito from '@/components/kito';
import BottomSheet from '@/components/phone/bottom-sheet';
import Chip from '@/components/phone/chip';
import Steps from '@/components/phone/steps';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { cn } from '@/lib/utils';
import { Link, useForm } from '@inertiajs/react';
import { Check, ChevronDown, Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import { countSmsParts, isGsm } from '../../../lib/sms.js';
import campaigns from '../../../routes/campaigns/index.ts';
import senderIdRoutes from '../../../routes/sender-ids/index.ts';

const MAX_PAGES = 3;

function SenderPicker({ senderIds, sharedSender, value, onChange, error }) {
    const [open, setOpen] = useState(false);
    const options = [
        ...senderIds.map((sender) => ({
            value: sender.sender_id,
            name: sender.sender_id,
            chip: sender.status === 'approved' ? ['green', 'Approved'] : ['amber', 'Being checked'],
            disabled: sender.status !== 'approved',
        })),
        { value: null, name: sharedSender, chip: ['grey', 'Shared'], hint: 'Used until your own sender ID is approved.' },
    ];
    const chosen = options.find((option) => option.value === value) ?? options.at(-1);

    return (
        <div className="flex flex-col gap-1.5">
            <span className="text-[13px] font-semibold text-muted-foreground">Send as</span>
            <BottomSheet
                open={open}
                onOpenChange={setOpen}
                title="Send as"
                trigger={
                    <button
                        type="button"
                        className="flex min-h-12 items-center gap-2.5 rounded-[10px] border-[1.5px] border-input bg-card px-3 text-left text-[15px] font-bold"
                    >
                        <BrandIcon name="sender-id" className="text-primary" />
                        <span className="flex-1">{chosen.name}</span>
                        <Chip tone={chosen.chip[0]}>{chosen.chip[1]}</Chip>
                        <ChevronDown className="size-[18px] text-muted-foreground" />
                    </button>
                }
            >
                {options.map((option) => (
                    <button
                        key={option.name + option.value}
                        type="button"
                        disabled={option.disabled}
                        onClick={() => {
                            onChange(option.value);
                            setOpen(false);
                        }}
                        className="flex min-h-[60px] items-center gap-3 border-b text-left disabled:opacity-60"
                    >
                        <Check className={cn('size-5 text-primary', option !== chosen && 'invisible')} />
                        <span className="flex-1">
                            <span className="block text-[15px] font-bold">{option.name}</span>
                            {option.hint && <span className="block text-[13px] text-muted-foreground">{option.hint}</span>}
                        </span>
                        <Chip tone={option.chip[0]}>{option.chip[1]}</Chip>
                    </button>
                ))}
                <Link href={senderIdRoutes.create().url} className="flex min-h-13 items-center gap-2 text-sm font-bold text-primary">
                    <Plus className="size-5" />
                    Request a sender ID (24 to 72 hours)
                </Link>
            </BottomSheet>
            {error && <p role="alert" className="text-xs font-semibold text-danger">{error}</p>}
        </div>
    );
}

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

            <section className="flex flex-col gap-3 rounded-2xl bg-ink p-4 text-white">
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
