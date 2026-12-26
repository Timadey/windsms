import { cn } from '@/lib/utils';

/** A headline figure. `note` says what it does or does not include. */
export function Stat({ label, value, note, className }) {
    return (
        <div className={cn('rounded-2xl border bg-card p-4', className)}>
            <p className="text-[13px] font-semibold text-muted-foreground">{label}</p>
            <p className="mt-1 text-xl font-extrabold tracking-tight wrap-anywhere sm:text-2xl">{value}</p>
            {note && <p className="mt-1 text-xs text-muted-foreground">{note}</p>}
        </div>
    );
}

export function StatGrid({ title, children }) {
    return (
        <section className="space-y-3">
            <h2 className="font-display text-lg font-bold">{title}</h2>
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">{children}</div>
        </section>
    );
}

export const count = (number) => Number(number).toLocaleString('en-NG');

/** "87%", or a dash when there is nothing to share out. */
export const share = (part, whole) => (whole ? `${Math.round((100 * part) / whole)}%` : '–');
