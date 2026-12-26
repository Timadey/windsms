import CodeInput from '@/components/phone/code-input';
import BottomSheet from '@/components/phone/bottom-sheet';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { confirm } from '@/routes/two-factor';
import { useForm } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { useEffect, useState } from 'react';

function Scan({ qrCodeSvg, setupKey, errors, onRetry, onNext, nextLabel }) {
    const [copied, copy] = useClipboard();

    if (errors.length > 0) {
        return (
            <div className="flex flex-col gap-3 py-3">
                <p role="alert" className="text-sm text-danger">We couldn't load your setup code. Please try again.</p>
                <Button size="xl" onClick={onRetry}>Try again</Button>
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-3.5">
            <p className="text-sm text-muted-foreground">
                Scan this with an authenticator app, like Google Authenticator. On this phone? Copy the key into the app
                instead.
            </p>
            <div className="flex size-52 items-center justify-center self-center rounded-2xl border bg-white p-3 [&_svg]:size-full">
                {qrCodeSvg ? <div className="size-full" dangerouslySetInnerHTML={{ __html: qrCodeSvg }} /> : <Spinner className="size-6!" />}
            </div>
            <button
                type="button"
                disabled={!setupKey}
                onClick={() => copy(setupKey)}
                className="flex min-h-12 items-center gap-3 rounded-xl bg-muted px-3.5 py-2 text-left"
            >
                <span className="min-w-0 flex-1 font-mono text-sm font-semibold break-all">{setupKey ?? 'Loading…'}</span>
                <span className="flex items-center gap-1.5 text-[13px] font-bold text-primary">
                    {copied && copied === setupKey ? <><Check className="size-4" /> Copied</> : <><Copy className="size-4" /> Copy key</>}
                </span>
            </button>
            <Button size="xl" onClick={onNext} disabled={!setupKey}>{nextLabel}</Button>
        </div>
    );
}

function Confirm({ onDone, onBack }) {
    const form = useForm({ code: '' });

    return (
        <form
            className="flex flex-col gap-3.5"
            onSubmit={(e) => {
                e.preventDefault();
                form.post(confirm().url, { errorBag: 'confirmTwoFactorAuthentication', preserveScroll: true, onSuccess: onDone, onError: () => form.setData('code', '') });
            }}
        >
            <p className="text-sm text-muted-foreground">Now type the 6 digits the app shows for windsms.</p>
            <CodeInput value={form.data.code} onChange={(code) => form.setData('code', code)} error={form.errors.code} />
            <Button size="xl" disabled={form.processing || form.data.code.length < 6}>
                {form.processing && <Spinner />}
                Turn on
            </Button>
            <Button type="button" size="xl" variant="ghost" className="text-primary" onClick={onBack}>Back</Button>
        </form>
    );
}

export default function TwoFactorSetup({ open, onClose, requiresConfirmation, qrCodeSvg, manualSetupKey, fetchSetupData, errors }) {
    const [typing, setTyping] = useState(false);

    useEffect(() => {
        if (open && !qrCodeSvg) fetchSetupData();
    }, [open, qrCodeSvg, fetchSetupData]);

    const close = () => {
        setTyping(false);
        onClose();
    };

    return (
        <BottomSheet open={open} onOpenChange={(next) => !next && close()} title={typing ? 'Check it works' : 'Add windsms to your app'}>
            {typing ? (
                <Confirm onDone={close} onBack={() => setTyping(false)} />
            ) : (
                <Scan
                    qrCodeSvg={qrCodeSvg}
                    setupKey={manualSetupKey}
                    errors={errors}
                    onRetry={fetchSetupData}
                    onNext={requiresConfirmation ? () => setTyping(true) : close}
                    nextLabel={requiresConfirmation ? "I've added it" : 'Done'}
                />
            )}
        </BottomSheet>
    );
}
