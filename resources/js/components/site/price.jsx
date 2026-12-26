import { cn } from '@/lib/utils';
import { formatNaira } from '../../lib/money.js';

export default function Price({ name, kobo, use, also, dark, children }) {
    return (
        <div className={cn('flex flex-1 flex-col gap-1 rounded-2xl p-4 md:p-6', dark ? 'bg-panel text-white' : 'border bg-card')}>
            <h3 className={cn('font-sans text-[13px] font-bold tracking-normal', dark ? 'text-line' : 'text-muted-foreground')}>{name}</h3>
            {kobo ? (
                <>
                    <p className="font-display text-[28px] leading-tight font-extrabold tabular-nums md:text-4xl">{formatNaira(kobo)}</p>
                    <p className={cn('text-xs', dark ? 'text-line' : 'text-muted-foreground')}>per page</p>
                </>
            ) : (
                <p className="font-display text-xl font-extrabold">Coming soon</p>
            )}
            <p className={cn('mt-1.5 text-[13px]', dark ? 'text-line' : 'text-muted-foreground')}>{use}</p>
            {also && <p className={cn('mt-auto pt-1.5 text-xs', dark ? 'text-line' : 'text-muted-foreground')}>Other SMS companies call this “{also}”.</p>}
            {children}
        </div>
    );
}
