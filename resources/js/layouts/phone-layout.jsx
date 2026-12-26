import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import FlashMessage from '@/components/flash-message';
import BottomNav from '@/components/phone/bottom-nav';
import FrozenNotice from '@/components/frozen-notice';
import SupplierCostNotice from '@/components/supplier-cost-notice';
import { cn } from '@/lib/utils';
import { Head, Link } from '@inertiajs/react';
import { ChevronLeft, X } from 'lucide-react';

/**
 * The core screens. On a phone: one column, thumb-height actions in `footer`
 * and tabs along the bottom. From tablet width the sidebar takes over from
 * the tabs and the column is centred.
 *
 * Main screens pass `tab`; steps inside a task pass `back` instead.
 */
export default function PhoneLayout({
    title,
    heading,
    tab,
    back,
    close = false,
    action,
    footer,
    floating,
    className,
    children,
}) {
    const BackIcon = close ? X : ChevronLeft;

    return (
        <AppShell variant="sidebar">
            <Head title={title} />
            <FlashMessage />
            <AppSidebar />
            <AppContent variant="sidebar">
                <FrozenNotice />
                {tab && <SupplierCostNotice />}
                <div className="relative mx-auto flex w-full max-w-xl flex-1 flex-col leading-[1.45] md:pt-4">
                    {back ? (
                        <header className="flex min-h-[60px] items-center gap-1 py-2 pr-5 pl-1">
                            <Link
                                href={back}
                                aria-label={close ? 'Close' : 'Back'}
                                className="flex size-11 shrink-0 items-center justify-center rounded-xl hover:bg-muted"
                            >
                                <BackIcon className="size-[22px]" strokeWidth={2.2} />
                            </Link>
                            <h1 className="min-w-0 flex-1 truncate text-xl font-extrabold">
                                {heading ?? title}
                            </h1>
                            {action}
                        </header>
                    ) : (
                        heading !== null && (
                            <header className="flex min-h-[60px] items-center justify-between px-5 pt-4">
                                <h1 className="text-[26px] leading-tight font-extrabold">
                                    {heading ?? title}
                                </h1>
                                {action}
                            </header>
                        )
                    )}

                    <div className={cn('flex flex-1 flex-col px-5 pb-6', className)}>
                        {children}
                    </div>

                    {floating && (
                        <div className="sticky bottom-24 z-10 flex justify-end px-5 pb-4 md:bottom-4">
                            {floating}
                        </div>
                    )}
                    {footer && (
                        <div className="sticky bottom-0 z-10 flex flex-col gap-2 border-t bg-card px-5 pt-3 pb-[max(1.25rem,env(safe-area-inset-bottom))] md:rounded-t-2xl md:border-x">
                            {footer}
                        </div>
                    )}
                </div>
                {tab && <BottomNav current={tab} />}
            </AppContent>
        </AppShell>
    );
}
