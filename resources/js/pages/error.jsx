import AppLogo from '@/components/app-logo';
import Kito from '@/components/kito';
import { Button } from '@/components/ui/button';
import { Head } from '@inertiajs/react';

const messages = {
    403: ['You can’t open this page', 'Your account does not have access to it.'],
    404: ['We can’t find that page', 'The link may be old, or the page may have moved.'],
    500: ['Something went wrong', 'The problem is on our side. Please try again in a moment.'],
    503: ['Back in a moment', 'We are making a quick update. Please try again shortly.'],
};

export default function ErrorPage({ status }) {
    const [title, text] = messages[status] ?? messages[500];

    return (
        <main className="flex min-h-svh flex-col items-center justify-center gap-6 p-6 text-center">
            <Head title={title} />
            <AppLogo />
            <Kito pose="oops" className="w-36" />
            <div>
                <h1 className="text-2xl font-extrabold sm:text-3xl">{title}</h1>
                <p className="mt-2 text-muted-foreground">{text}</p>
            </div>
            <Button asChild>
                {/* A full page load, in case the app itself is what failed. */}
                <a href="/">Go to the home page</a>
            </Button>
        </main>
    );
}
