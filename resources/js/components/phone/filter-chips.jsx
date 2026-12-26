import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

/** Links, so a filtered list can be reloaded and shared. */
export default function FilterChips({ label, items, current }) {
    return (
        <nav aria-label={label} className="-mx-5 flex gap-2 overflow-x-auto px-5 py-1 [scrollbar-width:none]">
            {items.map(({ value, name, href }) => (
                <Link
                    key={name}
                    href={href}
                    preserveScroll
                    aria-current={value === current ? 'true' : undefined}
                    className={cn(
                        // Taller to touch than it looks.
                        'relative flex min-h-9 shrink-0 items-center rounded-full px-3.5 text-[13px] font-semibold after:absolute after:-inset-y-1 after:inset-x-0',
                        value === current ? 'bg-foreground text-background' : 'border-[1.5px] border-input bg-card',
                    )}
                >
                    {name}
                </Link>
            ))}
        </nav>
    );
}
