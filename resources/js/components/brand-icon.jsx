import { cn } from '@/lib/utils';

/** A brand kit icon. It is drawn as a mask, so it takes the text colour. */
export default function BrandIcon({ name, className }) {
    const mask = `url(/brand/icons/${name}.svg) center / contain no-repeat`;

    return (
        <span
            aria-hidden="true"
            className={cn('inline-block size-5 shrink-0 bg-current', className)}
            style={{ mask, WebkitMask: mask }}
        />
    );
}
