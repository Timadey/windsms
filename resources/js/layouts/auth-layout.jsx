import FlashMessage from '@/components/flash-message';
import Kito from '@/components/kito';
import Breeze from '@/components/phone/breeze';
import { home } from '@/routes';
import { Head, Link } from '@inertiajs/react';

/** Sign up, log in and the pages around them: a blue heading over a form. */
export default function AuthLayout({ title, heading = title, lead, pose = 'hello', link, children }) {
    return (
        <div className="min-h-svh bg-background leading-[1.45] md:flex md:items-center md:justify-center md:p-10">
            <Head title={title} />
            <FlashMessage />
            <div className="mx-auto w-full max-w-lg overflow-hidden md:rounded-3xl md:border">
                <header className="relative overflow-hidden bg-breeze px-5 pt-5 pb-10 text-white">
                    <Breeze className="top-16 -right-24" />
                    <div className="relative flex items-center justify-between">
                        <Link href={home()} className="flex min-h-11 items-center">
                            <img src="/brand/logo/windsms-wordmark-white.svg" alt="windsms" className="h-6 w-auto" />
                        </Link>
                        {link && (
                            <Link href={link.href} prefetch className="flex min-h-11 items-center text-sm font-bold underline">
                                {link.label}
                            </Link>
                        )}
                    </div>
                    <div className="relative mt-3.5 flex items-end gap-2">
                        <div className="flex-1">
                            <h1 className="text-[32px] leading-[1.05] font-extrabold">{heading}</h1>
                            {lead && <p className="mt-1.5 text-sm text-mist">{lead}</p>}
                        </div>
                        <Kito pose={pose} onBlue className="w-24" />
                    </div>
                </header>
                <main className="relative -mt-5 rounded-t-[20px] bg-background p-5">{children}</main>
            </div>
        </div>
    );
}
