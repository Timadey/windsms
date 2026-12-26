import { cn } from '@/lib/utils';

/** A card of "label … value" lines. */
export function Summary({ className, children }) {
    return (
        <dl className={cn('w-full divide-y rounded-2xl border bg-card px-4 text-left', className)}>
            {children}
        </dl>
    );
}

export function SummaryRow({ label, children, strong = false }) {
    return (
        <div className={cn('flex justify-between gap-4 py-2.5 tabular-nums', strong ? 'text-base font-bold' : 'text-sm')}>
            <dt className={cn('shrink-0', !strong && 'text-muted-foreground')}>{label}</dt>
            <dd className="min-w-0 text-right font-bold wrap-break-word">{children}</dd>
        </div>
    );
}
