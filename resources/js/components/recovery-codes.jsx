import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { regenerateRecoveryCodes } from '@/routes/two-factor';
import { router } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { useState } from 'react';

export default function RecoveryCodes({ codes, fetchCodes, errors }) {
    const [shown, setShown] = useState(false);
    const [busy, setBusy] = useState(false);
    const [copied, copy] = useClipboard();
    const all = codes.join('\n');

    const show = async () => {
        setBusy(true);
        await fetchCodes();
        setBusy(false);
        setShown(true);
    };
    const replace = () => {
        if (!confirm('Make new codes? The old ones will stop working.')) return;
        router.post(regenerateRecoveryCodes().url, {}, {
            preserveScroll: true,
            onStart: () => setBusy(true),
            onSuccess: fetchCodes,
            onFinish: () => setBusy(false),
        });
    };

    return (
        <section className="flex flex-col gap-3 rounded-2xl border bg-card p-4">
            <div>
                <h2 className="text-lg font-extrabold">Recovery codes</h2>
                <p className="text-sm text-muted-foreground">
                    If you lose your phone, one of these gets you in. Each works once, so keep them somewhere safe.
                </p>
            </div>
            {shown && codes.length > 0 && (
                <ul aria-label="Recovery codes" className="grid gap-1 rounded-xl bg-muted p-3.5 font-mono text-sm">
                    {codes.map((code) => <li key={code} className="break-all">{code}</li>)}
                </ul>
            )}
            {shown && errors.length > 0 && <p role="alert" className="text-sm text-danger">We couldn't load your codes. Please try again.</p>}
            {shown && codes.length > 0 ? (
                <div className="flex gap-2.5">
                    <Button className="flex-1" onClick={() => copy(all)}>
                        {copied === all ? <Check /> : <Copy />}
                        {copied === all ? 'Copied' : 'Copy all'}
                    </Button>
                    <Button className="flex-1" variant="outline" disabled={busy} onClick={replace}>
                        {busy && <Spinner />}
                        Make new codes
                    </Button>
                </div>
            ) : (
                <Button variant="outline" disabled={busy} onClick={show}>
                    {busy && <Spinner />}
                    Show my codes
                </Button>
            )}
        </section>
    );
}
