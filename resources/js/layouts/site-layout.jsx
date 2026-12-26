import Kito from '@/components/kito';
import Breeze from '@/components/phone/breeze';
import { SiteFooter, SiteNav, wrap } from '@/components/site/site-nav';
import { cn } from '@/lib/utils';
import { Head } from '@inertiajs/react';

/** The public pages other than Home: a blue heading, then the page. */
export default function SiteLayout({ title, description, heading = title, lead, pose, className, children }) {
    return (
        <div className="flex min-h-svh flex-col bg-background leading-[1.45] text-foreground">
            <Head title={title}>
                {description && <meta head-key="description" name="description" content={description} />}
            </Head>
            <header className="relative overflow-hidden bg-breeze text-white">
                <div className={cn(wrap, 'relative pt-4 pb-8 md:pb-14')}>
                    <Breeze className="hidden md:top-20 md:right-10 md:block md:scale-150" />
                    <div className="relative">
                        <SiteNav />
                        <div className="mt-4 flex items-end justify-between gap-4 md:mt-10">
                            <div className="md:max-w-2xl">
                                <h1 className="text-[36px] leading-[1.02] font-extrabold md:text-6xl">{heading}</h1>
                                {lead && <p className="mt-2.5 text-[15px] text-mist md:mt-4 md:text-xl">{lead}</p>}
                            </div>
                            {pose && <Kito pose={pose} onBlue className="w-20 md:w-36" />}
                        </div>
                    </div>
                </div>
            </header>
            <main className={cn(wrap, 'flex flex-1 flex-col gap-9 py-7 md:gap-14 md:py-14', className)}>{children}</main>
            <SiteFooter />
        </div>
    );
}
