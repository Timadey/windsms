import { cn } from '@/lib/utils';
import { useId } from 'react';

export const fieldBox =
    'flex min-h-12 items-center rounded-[10px] border-[1.5px] border-input bg-card focus-within:border-primary has-aria-invalid:border-destructive';

/** A label, a full-height input and either its hint or what went wrong. */
export default function Field({
    label,
    hint,
    error,
    prefix,
    suffix,
    id,
    className,
    ...props
}) {
    const generated = useId();
    const inputId = id ?? generated;
    const note = error || hint;

    return (
        <div className={cn('flex flex-col gap-1.5', className)}>
            <label htmlFor={inputId} className="text-[13px] font-semibold text-muted-foreground">
                {label}
            </label>
            <div className={fieldBox}>
                {prefix && (
                    <span className="pl-3 text-[15px] font-semibold text-muted-foreground">
                        {prefix}
                    </span>
                )}
                <input
                    id={inputId}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={note ? `${inputId}-note` : undefined}
                    className="h-11 min-w-0 flex-1 bg-transparent px-3 text-base font-medium outline-none placeholder:text-muted-foreground"
                    {...props}
                />
                {suffix}
            </div>
            {note && (
                <span
                    id={`${inputId}-note`}
                    role={error ? 'alert' : undefined}
                    className={cn(
                        'text-xs',
                        error ? 'font-semibold text-danger' : 'text-muted-foreground',
                    )}
                >
                    {note}
                </span>
            )}
        </div>
    );
}
