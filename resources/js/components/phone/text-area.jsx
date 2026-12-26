import { cn } from '@/lib/utils';
import { useId } from 'react';

/** Field, for more than one line. It grows with the text. */
export default function TextArea({ label, hint, error, footer, ...props }) {
    const id = useId();
    const note = error || hint;

    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-[13px] font-semibold text-muted-foreground">{label}</label>
            <div className={cn('overflow-hidden rounded-xl border-[1.5px] bg-card focus-within:border-primary', error ? 'border-destructive' : 'border-input')}>
                <textarea
                    id={id}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={note ? `${id}-note` : undefined}
                    className="block field-sizing-content min-h-28 w-full resize-none bg-transparent p-3 text-base outline-none placeholder:text-muted-foreground"
                    {...props}
                />
                {footer}
            </div>
            {note && (
                <p id={`${id}-note`} role={error ? 'alert' : undefined} className={cn('text-xs', error ? 'font-semibold text-danger' : 'text-muted-foreground')}>
                    {note}
                </p>
            )}
        </div>
    );
}
