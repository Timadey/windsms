import AppLogo from '@/components/app-logo';
import { cn } from '@/lib/utils';
import { contact, dashboard, login, pricing, privacy, terms } from '@/routes';
import { Link, usePage } from '@inertiajs/react';

/** The column every public page sits in. */
export const wrap = 'mx-auto w-full max-w-5xl px-5';

/** White on blue, across the top of every public page. */
export function SiteNav() {
    const { auth } = usePage().props;
    const link = 'flex min-h-11 items-center px-2 md:px-4';

    return (
        <nav aria-label="Site" className="flex items-center justify-between">
            <Link href="/" aria-label="windsms home" className="flex min-h-11 items-center">
                <img src="/brand/logo/windsms-wordmark-white.svg" alt="windsms" className="h-6 w-auto" />
            </Link>
            <div className="-mr-2 flex text-sm font-bold">
                <Link href={pricing()} prefetch className={link}>Pricing</Link>
                <Link href={auth.user ? dashboard() : login()} prefetch className={link}>
                    {auth.user ? 'Dashboard' : 'Log in'}
                </Link>
            </div>
        </nav>
    );
}

const pages = [
    ['Pricing', pricing()],
    ['API docs', '/docs'],
    ['Contact', contact()],
    ['Terms', terms()],
    ['Privacy', privacy()],
];

export function SiteFooter() {
    return (
        <footer className="border-t">
            <div className={cn(wrap, 'flex flex-col gap-2.5 pt-5 pb-8 md:flex-row md:items-center md:justify-between')}>
                <AppLogo className="h-5 self-start" />
                <nav aria-label="More pages" className="-ml-2 flex flex-wrap text-[13px] text-primary underline">
                    {pages.map(([name, href]) => (
                        <Link key={name} href={href} prefetch className="flex min-h-11 items-center px-2">{name}</Link>
                    ))}
                </nav>
            </div>
        </footer>
    );
}
