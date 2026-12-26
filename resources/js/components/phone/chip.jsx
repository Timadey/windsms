import { cn } from '@/lib/utils';

const tones = {
    blue: 'bg-muted text-primary',
    green: 'bg-success-bg text-success',
    amber: 'bg-warning-bg text-warning',
    red: 'bg-danger-bg text-danger',
    grey: 'bg-quiet text-muted-foreground',
};

export default function Chip({ tone = 'grey', className, children }) {
    return (
        <span
            className={cn(
                'shrink-0 rounded-md px-[9px] py-1 text-xs font-bold whitespace-nowrap',
                tones[tone],
                className,
            )}
        >
            {children}
        </span>
    );
}
