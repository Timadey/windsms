import { BluePanel } from '@/components/phone/breeze';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';
import { Link, usePage } from '@inertiajs/react';

/** The one thing every public page asks people to do. */
export function StartButton({ canRegister = true, className }) {
    const { auth } = usePage().props;
    const [href, label] = auth.user
        ? [dashboard(), 'Go to your dashboard']
        : canRegister
          ? [register(), 'Create free account']
          : [login(), 'Log in'];

    return (
        <Button asChild size="xl" variant="onBlue" className={className}>
            <Link href={href} prefetch>{label}</Link>
        </Button>
    );
}

export function StartPanel({ canRegister }) {
    return (
        <BluePanel className="px-5 py-6 max-md:[&>svg]:hidden md:p-12">
            <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between md:gap-10">
                <h2 className="text-[26px] leading-tight font-extrabold md:max-w-md md:text-4xl">
                    Your first campaign is one breeze away.
                </h2>
                <StartButton canRegister={canRegister} className="md:px-8" />
            </div>
        </BluePanel>
    );
}
