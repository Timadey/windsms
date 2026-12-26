import { cn } from '@/lib/utils';

/** The sky-blue gust drawn across blue panels. */
export default function Breeze({ className }) {
    return (
        <svg
            width="200"
            height="70"
            viewBox="0 0 200 70"
            aria-hidden="true"
            className={cn('pointer-events-none absolute top-1.5 -right-6', className)}
        >
            <path
                d="M8 40C60 22 110 58 160 34C178 26 184 12 172 10C162 9 160 24 174 28"
                fill="none"
                stroke="var(--color-sky)"
                strokeWidth="3"
                strokeLinecap="round"
            />
        </svg>
    );
}

export function BluePanel({ className, children }) {
    return (
        <section
            className={cn(
                'relative overflow-hidden rounded-[20px] bg-breeze p-[18px] text-white *:relative [&>svg]:absolute',
                className,
            )}
        >
            <Breeze />
            {children}
        </section>
    );
}
