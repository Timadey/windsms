import { cn } from '@/lib/utils';

/** Two or three choices side by side. */
export default function Segmented({ label, options, value, onChange }) {
    return (
        <div role="radiogroup" aria-label={label} className="flex rounded-xl bg-muted p-1">
            {options.map((option) => {
                const chosen = option.value === value;
                return (
                    <button
                        key={option.value}
                        type="button"
                        role="radio"
                        aria-checked={chosen}
                        onClick={() => onChange(option.value)}
                        className={cn(
                            'flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-[9px] px-1 text-sm [&_svg]:size-[18px]',
                            chosen ? 'bg-card font-bold shadow-sm' : 'font-semibold text-muted-foreground',
                        )}
                    >
                        {option.icon}
                        {option.name}
                    </button>
                );
            })}
        </div>
    );
}
