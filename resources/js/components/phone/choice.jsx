import { cn } from '@/lib/utils';

/** A bordered row with a checkbox or radio, outlined when chosen. */
export default function Choice({ type = 'checkbox', checked, align = 'center', className, children, ...props }) {
    return (
        <label
            className={cn(
                'flex cursor-pointer gap-3 rounded-[14px] border-[1.5px] bg-card px-3.5 has-focus-visible:ring-3 has-focus-visible:ring-ring/50',
                align === 'center' ? 'min-h-[60px] items-center py-2' : 'items-start py-3',
                checked ? 'border-primary ring-[0.5px] ring-primary' : 'border-input',
                props.disabled && 'cursor-not-allowed bg-transparent opacity-60',
                className,
            )}
        >
            <input
                type={type}
                checked={checked}
                className={cn('size-5 shrink-0 accent-primary outline-none', align !== 'center' && 'mt-0.5')}
                {...props}
            />
            {children}
        </label>
    );
}
