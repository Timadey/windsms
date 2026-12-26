import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { Check, ChevronRight } from 'lucide-react';

/** A tappable line: icon, title, one line of help. */
export default function ActionRow({ icon, title, hint, href, done, className, ...props }) {
    const Row = href ? Link : 'button';

    return (
        <Row
            {...(href ? { href } : { type: 'button' })}
            className={cn(
                'flex min-h-[60px] w-full items-center gap-3 border-b py-2 text-left last:border-b-0',
                className,
            )}
            {...props}
        >
            <span
                className={cn(
                    'flex size-10 shrink-0 items-center justify-center rounded-xl [&_svg]:size-[22px]',
                    done ? 'bg-success-bg text-success' : 'bg-muted text-primary',
                )}
            >
                {done ? <Check strokeWidth={2.2} /> : icon}
            </span>
            <span className="min-w-0 flex-1">
                <span className="block text-[15px] font-bold">{title}</span>
                {hint && (
                    <span className="block text-[13px] text-muted-foreground">{hint}</span>
                )}
            </span>
            <ChevronRight className="size-[18px] shrink-0 text-muted-foreground" />
        </Row>
    );
}
