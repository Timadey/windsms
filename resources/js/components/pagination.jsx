import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

function decodeHtmlEntities(value) {
    const node = document.createElement('textarea');
    node.innerHTML = value;
    return node.value;
}

export default function Pagination({ links = [] }) {
    if (!links.length) return null;

    return (
        <div className="mt-8 flex justify-center">
            <nav className="flex flex-wrap items-center justify-center gap-2 text-sm">
                {links.map((link, index) => (
                    <Link
                        key={index}
                        href={link.url || '#'}
                        preserveScroll
                        className={cn(
                            'inline-flex min-h-11 items-center px-3 rounded-lg md:min-h-9 border transition-all duration-200',
                            'focus:outline-none focus:ring-2 focus:ring-primary',
                            link.active
                                ? 'bg-primary border-primary text-primary-foreground '
                                : 'border-border bg-card text-foreground hover:bg-muted hover:border-primary hover:text-primary     ',
                            !link.url && 'cursor-not-allowed opacity-50'
                        )}
                    >
                        {decodeHtmlEntities(link.label)}
                    </Link>
                ))}
            </nav>
        </div>
    );
}
