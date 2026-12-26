import BrandIcon from '@/components/brand-icon';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { Link } from '@inertiajs/react';
import { ChartNoAxesColumn, House } from 'lucide-react';
import billing from '../../routes/billing/index.ts';
import campaigns from '../../routes/campaigns/index.ts';
import subscribers from '../../routes/subscribers/index.ts';

/** On a phone nothing hovers, so the tabs fetch their pages up front. */
const ahead =
    typeof window !== 'undefined' && window.matchMedia('(max-width: 767px)').matches
        ? 'mount'
        : false;

function Tab({ href, label, active, children }) {
    return (
        <Link
            href={href}
            prefetch={active ? false : ahead}
            cacheFor="1m"
            aria-current={active ? 'page' : undefined}
            className={cn(
                'flex min-h-12 min-w-15 flex-col items-center justify-center gap-0.5 rounded-lg text-[11px]',
                'active:bg-muted data-loading:text-primary',
                active
                    ? 'font-bold text-primary'
                    : 'font-semibold text-muted-foreground',
            )}
        >
            {children}
            <span>{label}</span>
        </Link>
    );
}

export default function BottomNav({ current }) {
    return (
        <nav
            aria-label="Main"
            className="sticky bottom-0 z-20 flex items-center justify-around border-t bg-card px-1.5 pt-1.5 pb-[max(0.875rem,env(safe-area-inset-bottom))] md:hidden"
        >
            <Tab href={dashboard().url} label="Home" active={current === 'home'}>
                <House className="size-[22px]" strokeWidth={1.8} />
            </Tab>
            <Tab
                href={campaigns.index().url}
                label="Campaigns"
                active={current === 'campaigns'}
            >
                <ChartNoAxesColumn className="size-[22px]" strokeWidth={1.8} />
            </Tab>
            <Link
                href={campaigns.create().url}
                prefetch={ahead}
                cacheFor="1m"
                aria-label="New campaign"
                className="-mt-[22px] flex size-14 items-center justify-center rounded-[18px] bg-primary text-primary-foreground shadow-[0_6px_16px_rgb(27_102_201/0.32)]"
            >
                <BrandIcon name="send" className="size-[26px]" />
            </Link>
            <Tab
                href={subscribers.index().url}
                label="Contacts"
                active={current === 'contacts'}
            >
                <BrandIcon name="contacts" className="size-[22px]" />
            </Tab>
            <Tab
                href={billing.index().url}
                label="Wallet"
                active={current === 'wallet'}
            >
                <BrandIcon name="wallet" className="size-[22px]" />
            </Tab>
        </nav>
    );
}
