import { Code } from '@/components/docs/code';
import { wrap } from '@/components/site/site-nav';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { examples } from '../../lib/api-examples.js';

const points = ['Free test keys, no real SMS', 'Told when each message lands', 'Safe to retry, never charged twice'];

/** The home page's section for people who want to send from their own app. */
export default function Developers({ apiUrl }) {
    const tabs = examples({
        method: 'POST',
        url: `${apiUrl}/messages`,
        body: { to: '08031234567', text: 'Your order is on the way' },
    });

    return (
        <section className={cn(wrap, 'grid gap-6 pt-11 md:grid-cols-2 md:items-center md:gap-16 md:pt-[72px]')}>
            <div className="min-w-0">
                <p className="text-sm font-bold text-primary">For developers</p>
                <h2 className="mt-1 text-[28px] leading-[1.05] font-extrabold md:text-[40px]">Send SMS from your own app.</h2>
                <p className="mt-2.5 max-w-[42ch] text-[15px] text-muted-foreground md:text-lg">
                    Login codes, receipts and delivery updates, sent by your website or app.
                </p>
                <ul className="mt-4 flex flex-col gap-2">
                    {points.map((point) => (
                        <li key={point} className="flex items-center gap-2 text-sm font-semibold md:text-base">
                            <Check className="size-[18px] shrink-0 text-success" strokeWidth={2.6} aria-hidden="true" />
                            {point}
                        </li>
                    ))}
                </ul>
                <Button asChild size="xl" variant="outline" className="mt-5 w-full md:w-auto">
                    <Link href="/docs" prefetch>Read the docs</Link>
                </Button>
            </div>
            <Code tabs={tabs} className="min-w-0" />
        </section>
    );
}
