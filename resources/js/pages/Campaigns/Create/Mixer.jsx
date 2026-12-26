import Kito from '@/components/kito';
import Choice from '@/components/phone/choice';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { cn } from '@/lib/utils';
import { router, usePage } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { countSmsParts } from '../../../lib/sms.js';
import campaigns from '../../../routes/campaigns/index.ts';

const kept = (versions) => versions.flatMap((version, i) => (version.keep ? [i] : []));

function Versions({ message, versions, mixing, onMix }) {
    const [keep, setKeep] = useState(() => kept(versions));
    const [saving, setSaving] = useState(false);
    const originalPages = countSmsParts(message);

    const save = () =>
        router.put(
            campaigns.create.mixer.save().url,
            { keep },
            { onStart: () => setSaving(true), onFinish: () => setSaving(false) },
        );

    return (
        <PhoneLayout
            title="AI mixer"
            back={campaigns.create.message().url}
            className="gap-3"
            footer={
                <div className="flex gap-2.5">
                    <Button size="xl" variant="outline" className="flex-1" disabled={mixing || saving} onClick={onMix}>
                        {mixing ? <Spinner /> : <RefreshCw />}
                        Mix again
                    </Button>
                    <Button size="xl" className="flex-[1.4]" disabled={mixing || saving} onClick={save}>
                        {saving && <Spinner />}
                        {keep.length === 0 ? 'Use only my message' : `Keep ${keep.length} ${keep.length === 1 ? 'version' : 'versions'}`}
                    </Button>
                </div>
            }
        >
            <div className="flex items-center gap-2.5">
                <Kito pose="mixing" className="w-16" />
                <div>
                    <h2 className="text-xl font-extrabold">
                        {versions.length} fresh {versions.length === 1 ? 'version' : 'versions'}
                    </h2>
                    <p className="text-[13px] text-muted-foreground">
                        Each customer gets one of the versions you keep, picked at random.
                    </p>
                </div>
            </div>
            <p className="line-clamp-3 rounded-xl bg-muted px-3 py-2.5 text-[13px]">
                <strong>Your message:</strong> {message}
            </p>
            {versions.map((version, i) => {
                const pages = countSmsParts(version.text);
                const dearer = pages > originalPages;
                const checked = keep.includes(i);

                return (
                    <Choice
                        key={i}
                        align="start"
                        checked={checked}
                        onChange={() => setKeep(checked ? keep.filter((other) => other !== i) : [...keep, i])}
                    >
                        <span className="flex min-w-0 flex-1 flex-col gap-1.5">
                            <span className="text-xs font-bold text-primary">Version {String.fromCharCode(65 + i)}</span>
                            <span className="text-sm wrap-break-word">{version.text}</span>
                            <span className={cn('text-xs font-medium tabular-nums', dearer ? 'font-bold text-warning' : 'text-muted-foreground')}>
                                {version.text.length} characters · {pages} {pages === 1 ? 'page' : 'pages'}
                                {dearer && `, costs ${pages === 2 * originalPages ? 'double' : 'more'}`}
                            </span>
                        </span>
                    </Choice>
                );
            })}
        </PhoneLayout>
    );
}

export default function Mixer({ message, versions }) {
    const { errors } = usePage().props;
    const [mixing, setMixing] = useState(false);
    const asked = useRef(false);

    const mix = () =>
        router.post(campaigns.create.mix().url, {}, {
            preserveScroll: true,
            onStart: () => setMixing(true),
            onFinish: () => setMixing(false),
        });

    useEffect(() => {
        if (versions.length === 0 && !asked.current) {
            asked.current = true;
            mix();
        }
    }, [versions.length]);

    if (versions.length > 0) {
        // A new mix starts with its own ticks.
        return <Versions key={JSON.stringify(versions.map((v) => v.text))} message={message} versions={versions} mixing={mixing} onMix={mix} />;
    }

    const failed = errors.mix && !mixing;

    return (
        <PhoneLayout
            title="AI mixer"
            back={campaigns.create.message().url}
            className="items-center justify-center gap-3.5 text-center"
            footer={
                failed && (
                    <>
                        <Button size="xl" onClick={mix}>Try again</Button>
                        <Button size="xl" variant="ghost" className="text-primary" onClick={() => router.visit(campaigns.create.review().url)}>
                            Send it as I wrote it
                        </Button>
                    </>
                )
            }
        >
            <Kito pose={failed ? 'oops' : 'mixing'} className={cn('w-36', !failed && 'animate-pulse motion-reduce:animate-none')} />
            <h2 className="text-[28px] leading-tight font-extrabold">{failed ? 'That mix didn’t work' : 'Mixing your message'}</h2>
            <p role="status" className="max-w-[300px] text-[15px] text-muted-foreground">
                {failed ? errors.mix : 'Writing fresh versions. This takes a few seconds.'}
            </p>
        </PhoneLayout>
    );
}
