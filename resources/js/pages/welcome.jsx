import CampaignShot from '@/components/landing/campaign-shot';
import Developers from '@/components/landing/developers';
import HeroScene from '@/components/landing/hero-scene';
import KitoWave from '@/components/landing/kito-wave';
import '@/components/landing/landing.css';
import { ContactsArt, SendArt, WriteArt } from '@/components/landing/step-art';
import { SiteFooter, SiteNav, wrap } from '@/components/site/site-nav';
import { StartButton } from '@/components/site/start';
import { cn } from '@/lib/utils';
import { pricing } from '@/routes';
import { Head, Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { formatNaira } from '../lib/money.js';

const steps = [
    ['Add contacts', 'From your phone or a file.', ContactsArt],
    ['Write once', 'Our AI mixer keeps every copy fresh.', WriteArt],
    ['Send', 'See the cost first, then tap send.', SendArt],
];

const promises = ['Cost shown before you send', 'Failed messages refunded', 'Your name, not a number'];

const startButton = 'h-[52px] px-7 text-base';

/** Marks the page's sections while they are off the screen, so landing.css can pause them. */
function useRestOffScreen() {
    const page = useRef(null);

    useEffect(() => {
        const observer = new IntersectionObserver((entries) =>
            entries.forEach(({ target, isIntersecting }) => target.classList.toggle('is-off', !isIntersecting)),
        );
        page.current.querySelectorAll('[data-moves]').forEach((part) => observer.observe(part));

        return () => observer.disconnect();
    }, []);

    return page;
}

export default function Welcome({ canRegister = true, prices, apiUrl }) {
    const page = useRestOffScreen();
    const known = [prices.promotional, prices.corporate].filter((kobo) => kobo !== null);

    return (
        <div ref={page} className="landing min-h-svh bg-background leading-[1.45] text-foreground">
            <Head title="Bulk SMS, made breezy">
                <meta
                    head-key="description"
                    name="description"
                    content="Send bulk SMS to all your customers from your phone. See the cost before you send, and get your money back for messages that fail."
                />
            </Head>

            <header className="overflow-hidden bg-breeze text-white">
                <div className={cn(wrap, 'pt-2.5')}>
                    <SiteNav />
                    <div className="grid pt-[22px] md:grid-cols-[1.05fr_.95fr] md:items-end md:gap-8 md:pt-10">
                        <div className="md:pb-16">
                            <h1 className="text-[46px] leading-[0.98] font-extrabold md:text-[76px]">Bulk SMS, made breezy.</h1>
                            <p className="mt-3 max-w-[28ch] text-[17px] text-mist md:text-xl">
                                Send to all your customers, right from your phone.
                            </p>
                            <div className="mt-[22px] flex flex-col gap-2.5 md:mt-[30px] md:flex-row md:items-center md:gap-5">
                                <StartButton canRegister={canRegister} className={startButton} />
                                <p className="text-center text-[13px] text-mist tabular-nums md:text-left md:text-sm">
                                    {known.length > 0 && `From ${formatNaira(Math.min(...known))} a page. `}No monthly fee.
                                </p>
                            </div>
                        </div>
                        <div data-moves className="mt-2 w-full max-w-[400px] justify-self-center md:mt-0 md:max-w-[520px]">
                            <HeroScene />
                        </div>
                    </div>
                </div>
            </header>

            <main>
                <section className={cn(wrap, 'pt-10 pb-11 md:py-[72px]')}>
                    <h2 className="text-[28px] leading-[1.05] font-extrabold md:text-[40px]">Three steps. That’s it.</h2>
                    <ol data-moves className="mt-[18px] grid gap-3.5 md:mt-7 md:grid-cols-3 md:gap-7">
                        {steps.map(([title, text, Art]) => (
                            <li key={title} className="flex items-center gap-3.5 md:flex-col md:items-start">
                                <div className="flex h-[74px] w-[88px] shrink-0 items-center justify-center rounded-2xl bg-muted md:h-[168px] md:w-full md:rounded-[20px]">
                                    <Art />
                                </div>
                                <div>
                                    <h3 className="font-sans text-base font-bold tracking-normal md:text-[19px]">{title}</h3>
                                    <p className="mt-0.5 text-sm text-muted-foreground md:text-base">{text}</p>
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>

                <section className="bg-panel text-white">
                    <div className={cn(wrap, 'grid gap-[26px] pt-11 pb-12 md:grid-cols-[1fr_auto] md:items-center md:gap-16 md:py-[72px]')}>
                        <div>
                            <h2 className="text-[32px] leading-[1.05] font-extrabold md:text-[52px]">Watch every message land.</h2>
                            <ul className="mt-4 flex flex-wrap gap-2 md:mt-6 md:flex-col md:items-start">
                                {promises.map((promise) => (
                                    <li
                                        key={promise}
                                        className="inline-flex items-center gap-1.5 rounded-full bg-sky/14 px-[11px] py-[7px] text-[13px] font-bold text-sky md:text-[15px]"
                                    >
                                        <Check className="size-[15px]" strokeWidth={2.6} aria-hidden="true" />
                                        {promise}
                                    </li>
                                ))}
                            </ul>
                        </div>
                        <div data-moves>
                            <CampaignShot pageKobo={prices.promotional ?? 699} />
                        </div>
                    </div>
                </section>

                <Developers apiUrl={apiUrl} />

                <div className={cn(wrap, 'pt-9 pb-10 md:pt-16 md:pb-[72px]')}>
                    <section
                        data-moves
                        className="grid gap-3.5 rounded-3xl bg-breeze px-5 pt-6 pb-[22px] text-center text-white md:grid-cols-[auto_1fr_auto] md:items-center md:gap-8 md:px-11 md:py-9 md:text-left"
                    >
                        <KitoWave className="h-auto w-28 justify-self-center" />
                        <h2 className="text-[27px] leading-[1.08] font-extrabold md:max-w-[14ch] md:text-[38px]">
                            Your first campaign is one breeze away.
                        </h2>
                        <div className="flex flex-col gap-1">
                            <StartButton canRegister={canRegister} className={startButton} />
                            <Link href={pricing()} prefetch className="flex min-h-11 items-center justify-center text-sm font-bold underline">
                                See pricing
                            </Link>
                        </div>
                    </section>
                </div>
            </main>

            <SiteFooter />
        </div>
    );
}
