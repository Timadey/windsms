import AppLogo from '@/components/app-logo';
import Kito from '@/components/kito';
import { BluePanel } from '@/components/phone/breeze';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { contact, dashboard, login, pricing, privacy, register, terms } from '@/routes';
import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { formatNaira } from '../lib/money.js';

const steps = [
    ['Top up your wallet', 'Pay with card, transfer or USSD. No subscription.'],
    ['Pick your customers', 'Add them from your phone, a file or a pasted list.'],
    ['Write, check the cost, send', 'See the most it can cost before you tap send, then watch each delivery land.'],
];

const questions = [
    ['What is a sender ID?', 'The name your customers see instead of a number, like BisiBakes. We get it approved for you in 24 to 72 hours.'],
    ['What happens to numbers on DND?', 'Promo messages can’t reach them. The Corporate route can, for alerts and important updates.'],
    ['Do I pay for messages that fail?', 'No. Once the network confirms a message failed, its cost goes back into your wallet.'],
];

const bubble = 'max-w-[280px] rounded-2xl rounded-bl px-3 py-2.5 text-[13px] leading-[1.4] md:max-w-[340px] md:text-[15px]';
const wrap = 'mx-auto w-full max-w-5xl px-5';

function Price({ name, kobo, use, dark }) {
    return (
        <div className={cn('flex flex-1 flex-col gap-1 rounded-2xl p-4 md:p-6', dark ? 'bg-ink text-white' : 'border bg-card')}>
            <h3 className={cn('font-sans text-[13px] font-bold tracking-normal', dark ? 'text-line' : 'text-muted-foreground')}>{name}</h3>
            {kobo === null ? (
                <p className="font-display text-xl font-extrabold">Coming soon</p>
            ) : (
                <>
                    <p className="font-display text-[28px] leading-tight font-extrabold tabular-nums md:text-4xl">{formatNaira(kobo)}</p>
                    <p className={cn('text-xs', dark ? 'text-line' : 'text-muted-foreground')}>per page</p>
                </>
            )}
            <p className={cn('mt-1.5 text-[13px]', dark ? 'text-line' : 'text-muted-foreground')}>{use}</p>
        </div>
    );
}

export default function Welcome({ canRegister = true, prices }) {
    const { auth } = usePage().props;
    const known = [prices.promotional, prices.corporate].filter((kobo) => kobo !== null);
    const start = auth.user
        ? { href: dashboard(), label: 'Go to your dashboard' }
        : canRegister
          ? { href: register(), label: 'Create free account' }
          : { href: login(), label: 'Log in' };
    const Start = ({ className }) => (
        <Button asChild size="xl" variant="onBlue" className={className}>
            <Link href={start.href}>{start.label}</Link>
        </Button>
    );

    return (
        <div className="min-h-svh bg-background leading-[1.45] text-foreground">
            <Head title="Bulk SMS, made breezy">
                <meta
                    head-key="description"
                    name="description"
                    content="Send promos to all your customers from your phone. See the cost before you send, and get your money back for messages that fail."
                />
            </Head>

            <header className="relative overflow-hidden bg-breeze text-white">
                <svg
                    viewBox="0 0 390 120"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                    className="absolute bottom-2 left-0 h-[90px] w-full md:h-32"
                >
                    <path
                        d="M-10 70C60 40 110 100 180 66C240 34 280 96 340 60C370 44 384 20 372 14C362 10 360 40 380 46"
                        fill="none"
                        stroke="var(--color-sky)"
                        strokeWidth="3"
                        strokeLinecap="round"
                        vectorEffect="non-scaling-stroke"
                    />
                </svg>
                <div className={cn(wrap, 'relative pt-4 pb-10 md:pb-16')}>
                    <nav aria-label="Site" className="flex items-center justify-between">
                        <Link href="/" aria-label="windsms home" className="flex min-h-11 items-center">
                            <img src="/brand/logo/windsms-wordmark-white.svg" alt="windsms" className="h-6 w-auto" />
                        </Link>
                        <div className="-mr-2 flex text-sm font-bold">
                            <Link href={pricing()} className="flex min-h-11 items-center px-2 md:px-4">Pricing</Link>
                            <Link href={auth.user ? dashboard() : login()} className="flex min-h-11 items-center px-2 md:px-4">
                                {auth.user ? 'Dashboard' : 'Log in'}
                            </Link>
                        </div>
                    </nav>
                    <div className="mt-5 grid items-center gap-5 md:mt-14 md:grid-cols-[1fr_auto] md:gap-16">
                        <div className="flex flex-col gap-5 md:gap-7">
                            <div className="flex flex-col gap-3 md:gap-5">
                                <h1 className="text-[46px] leading-[0.98] font-extrabold md:text-[76px]">
                                    Bulk SMS, made breezy.
                                </h1>
                                <p className="text-base text-mist md:max-w-xl md:text-xl">
                                    Send promos to all your customers from your phone. Our AI mixer writes fresh versions
                                    of every message, and you always see the cost before you send.
                                </p>
                            </div>
                            <div className="flex flex-col gap-2.5 md:flex-row md:items-center md:gap-5">
                                <Start className="md:px-8" />
                                <p className="text-center text-[13px] text-mist tabular-nums md:text-left md:text-sm">
                                    {known.length > 0 && `From ${formatNaira(Math.min(...known))} a page. `}No monthly fee.
                                </p>
                            </div>
                        </div>
                        <Kito pose="hello" onBlue className="w-[120px] justify-self-center md:w-60" />
                    </div>
                </div>
            </header>

            <main>
                <section className="bg-ink text-white">
                    <div className={cn(wrap, 'grid gap-4 py-9 md:grid-cols-2 md:items-center md:gap-16 md:py-20')}>
                        <div className="flex flex-col gap-4">
                            <p className="text-xs font-bold tracking-[0.1em] text-sky">AI MIXER</p>
                            <h2 className="text-[32px] leading-[1.05] font-extrabold md:text-5xl">
                                One message. Fresh every time.
                            </h2>
                            <p className="text-[15px] text-field md:text-lg">
                                Write your promo once. The mixer makes new versions in your voice, and each customer
                                gets one, so your message never feels copy-and-paste.
                            </p>
                        </div>
                        <div className="flex flex-col gap-2 py-2">
                            <p className={cn(bubble, 'self-start bg-white text-ink')}>
                                Weekend treat: 10% off meat pies at Bisi's Bakes!
                            </p>
                            <p className={cn(bubble, 'ml-7 self-start bg-mist text-ink')}>
                                Meat pies are 10% off this weekend. See you in Bodija!
                            </p>
                            <p className={cn(bubble, 'ml-14 self-start bg-breeze')}>
                                Pies are 10% off, Sat and Sun. Show this text!
                            </p>
                        </div>
                    </div>
                </section>

                <section className={cn(wrap, 'py-9 md:py-20')}>
                    <h2 className="text-[28px] font-extrabold md:text-4xl">Send in three steps</h2>
                    <ol className="mt-4 grid gap-[18px] md:mt-8 md:grid-cols-3 md:gap-8">
                        {steps.map(([title, text], i) => (
                            <li key={title} className="flex items-start gap-3.5 md:flex-col">
                                <span
                                    aria-hidden="true"
                                    className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-muted font-display text-lg font-extrabold text-primary"
                                >
                                    {i + 1}
                                </span>
                                <div>
                                    <h3 className="font-sans text-base font-bold tracking-normal">{title}</h3>
                                    <p className="text-sm text-muted-foreground md:text-base">{text}</p>
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>

                <div className={cn(wrap, 'grid gap-9 pb-9 md:grid-cols-2 md:gap-16 md:pb-20')}>
                    <section>
                        <h2 className="text-[28px] font-extrabold md:text-4xl">Simple pricing</h2>
                        <div className="mt-3.5 flex gap-2.5 md:mt-6">
                            <Price name="Promo" kobo={prices.promotional} use="Offers and news" />
                            <Price name="Corporate" kobo={prices.corporate} use="Alerts and OTPs, reaches DND" dark />
                        </div>
                        <p className="mt-3.5 text-[13px] text-muted-foreground">
                            A page is up to 160 characters. Longer messages, or ones with emoji, use more pages. The
                            Paystack fee is added when you top up.
                        </p>
                    </section>
                    <section>
                        <h2 className="mb-2 text-[28px] font-extrabold md:text-4xl">Questions</h2>
                        {questions.map(([question, answer]) => (
                            <details key={question} className="group border-b py-1">
                                <summary className="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 text-[15px] font-bold [&::-webkit-details-marker]:hidden">
                                    {question}
                                    <ChevronDown className="size-[18px] shrink-0 text-muted-foreground transition-transform group-open:rotate-180" />
                                </summary>
                                <p className="pb-3 text-sm text-muted-foreground">{answer}</p>
                            </details>
                        ))}
                    </section>
                </div>

                <div className={cn(wrap, 'pb-7 md:pb-20')}>
                    <BluePanel className="px-5 py-6 md:p-12">
                        <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between md:gap-10">
                            <h2 className="text-[26px] leading-tight font-extrabold md:max-w-md md:text-4xl">
                                Your first campaign is one breeze away.
                            </h2>
                            <Start className="md:px-8" />
                        </div>
                    </BluePanel>
                </div>
            </main>

            <footer className="border-t">
                <div className={cn(wrap, 'flex flex-col gap-2.5 pt-5 pb-8 md:flex-row md:items-center md:justify-between')}>
                    <AppLogo className="h-5 self-start" />
                    <nav aria-label="More pages" className="-ml-2 flex flex-wrap text-[13px] text-primary underline">
                        {[['Pricing', pricing()], ['Contact', contact()], ['Terms', terms()], ['Privacy', privacy()]].map(([name, href]) => (
                            <Link key={name} href={href} className="flex min-h-11 items-center px-2">{name}</Link>
                        ))}
                    </nav>
                </div>
            </footer>
        </div>
    );
}
