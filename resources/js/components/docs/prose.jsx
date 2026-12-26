import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

/** The few pieces the docs are written with. */
export const H2 = ({ id, children }) => <h2 id={id} className="mt-5 scroll-mt-6 font-display text-[22px] font-extrabold">{children}</h2>;
export const P = ({ children }) => <p className="text-[15px] leading-relaxed">{children}</p>;
export const C = ({ children }) => <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-[13px] wrap-anywhere">{children}</code>;
export const List = ({ items, ordered }) => {
    const Tag = ordered ? 'ol' : 'ul';
    return (
        <Tag className={cn('flex flex-col gap-2 pl-5 text-[15px] leading-relaxed', ordered ? 'list-decimal' : 'list-disc')}>
            {items.map((item, i) => <li key={i}>{item}</li>)}
        </Tag>
    );
};
export const To = ({ page, children }) => <Link href={page === 'quickstart' ? '/docs' : `/docs/${page}`} className="font-semibold text-primary underline">{children}</Link>;
export const Note = ({ children }) => <div className="rounded-xl bg-warning-bg px-4 py-3 text-[15px] leading-relaxed text-warning">{children}</div>;

/** Rows of a name and what it means. Stacks on a phone. */
export function Terms({ rows }) {
    return (
        <dl className="divide-y rounded-xl border bg-card">
            {rows.map(([name, meaning, note, id]) => (
                <div key={id ?? name} id={id} className="flex scroll-mt-6 flex-col gap-1 px-4 py-3 target:bg-muted md:flex-row md:gap-4">
                    <dt className="shrink-0 md:w-56">
                        <span className="font-mono text-[13px] font-bold wrap-anywhere">{name}</span>
                        {note && <span className="block text-xs text-muted-foreground">{note}</span>}
                    </dt>
                    <dd className="min-w-0 text-[15px] leading-relaxed">{meaning}</dd>
                </div>
            ))}
        </dl>
    );
}
