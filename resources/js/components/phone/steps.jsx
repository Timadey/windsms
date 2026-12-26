import { cn } from '@/lib/utils';

const steps = ['Who', 'Message', 'Review'];

export default function Steps({ current }) {
    return (
        <ol aria-label={`Step ${current} of ${steps.length}`} className="flex gap-2">
            {steps.map((name, i) => (
                <li
                    key={name}
                    aria-current={i + 1 === current ? 'step' : undefined}
                    className={cn(
                        'flex-1 border-t-4 pt-1.5 text-xs [border-image:none]',
                        i < current ? 'border-primary' : 'border-border',
                        i + 1 === current ? 'font-bold' : 'font-semibold text-muted-foreground',
                    )}
                >
                    {i + 1}. {name}
                </li>
            ))}
        </ol>
    );
}
