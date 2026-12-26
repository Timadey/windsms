import { Alert, AlertDescription } from '@/components/ui/alert';
import { cn } from '@/lib/utils';
import { usePage } from '@inertiajs/react';
import { CheckCircle2, X, XCircle } from 'lucide-react';
import { useEffect, useState } from 'react';

/** The outcome of the last action, shown for ten seconds. */
export default function FlashMessage() {
    const { flash } = usePage().props;
    const [dismissed, setDismissed] = useState(null);
    const message = flash?.success || flash?.error;
    const ok = Boolean(flash?.success);

    useEffect(() => {
        if (!message) return;

        const timer = setTimeout(() => setDismissed(flash), 10000);
        return () => clearTimeout(timer);
    }, [flash, message]);

    if (!message || dismissed === flash) return null;

    return (
        <div className="fixed inset-x-4 top-4 z-50 sm:right-6 sm:left-auto sm:w-full sm:max-w-md">
            <Alert
                className={cn(
                    'relative flex items-start gap-3 rounded-2xl p-4 pr-14',
                    ok ? 'bg-success-bg text-success' : 'bg-danger-bg text-danger',
                )}
            >
                {ok ? (
                    <CheckCircle2 className="mt-0.5 size-5" />
                ) : (
                    <XCircle className="mt-0.5 size-5" />
                )}
                <AlertDescription className="flex-1 text-sm leading-snug text-current">
                    {message}
                </AlertDescription>
                <button
                    type="button"
                    aria-label="Dismiss"
                    onClick={() => setDismissed(flash)}
                    className="absolute top-1 right-1 flex size-11 items-center justify-center rounded-xl"
                >
                    <X className="size-4" />
                </button>
            </Alert>
        </div>
    );
}
