import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';

export default function Pager({ page, back = 'Newer', next = 'Older', only }) {
    if (page.last_page <= 1) return null;

    const step = (url, label) =>
        url ? (
            <Button asChild variant="outline">
                <Link href={url} only={only}>{label}</Link>
            </Button>
        ) : (
            <span className="w-20" />
        );

    return (
        <nav aria-label="Pages" className="flex items-center justify-between pt-3 text-[13px] text-muted-foreground">
            {step(page.prev_page_url, back)}
            <span className="tabular-nums">Page {page.current_page} of {page.last_page}</span>
            {step(page.next_page_url, next)}
        </nav>
    );
}
