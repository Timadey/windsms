import { number } from '@/components/phone/campaign-row';
import Price from '@/components/site/price';
import { StartPanel } from '@/components/site/start';
import SiteLayout from '@/layouts/site-layout';
import { Check } from 'lucide-react';
import { routeHints, routeNames } from '../lib/routes.js';

const amounts = [2_000, 5_000, 10_000, 50_000];

const included = [
    'Contact groups, and import from a file',
    'Your own sender ID, once approved',
    'AI mixer for fresh versions',
    'Scheduled and repeating campaigns',
    'A delivery report for every number',
    'A balance that never expires',
];

const rules = [
    ['What is a page?', 'Up to 160 characters. Longer messages, or ones with emoji, use more pages, and we show you the count as you type.'],
    ['What if a message fails?', 'Once the network confirms it failed, its cost goes back into your wallet.'],
    ['What if someone has blocked marketing SMS?', 'Offers and news can’t reach them. Important updates can, such as login codes and receipts. You may know this block as Do Not Disturb, or DND.'],
    ['Are there other fees?', 'A provider fee is added when you top up. You see it before you pay, and the full amount you chose goes into your wallet. There is no monthly fee.'],
    ['What is a sender ID?', 'The name your customers see instead of a number, like BisiBakes. We get it approved for you in 24 to 72 hours.'],
];

export default function Pricing({ prices }) {
    const columns = [[routeNames.promotional, prices.promotional], [routeNames.corporate, prices.corporate]].filter(([, kobo]) => kobo);

    return (
        <SiteLayout
            title="Pricing"
            description="Pay per message in naira. No monthly fee, and your money back for messages that fail."
            heading="Pay for what you send"
            lead="Top up in naira and pay per page. No monthly fee, and your money back for messages that fail."
        >
            <section aria-label="Prices" className="flex gap-2.5 md:gap-5">
                <Price name={routeNames.promotional} kobo={prices.promotional} use={routeHints.promotional} also="promo" />
                <Price name={routeNames.corporate} kobo={prices.corporate} use={routeHints.corporate} also="corporate" dark />
            </section>

            {columns.length > 0 && (
                <section>
                    <h2 className="text-[26px] font-extrabold md:text-4xl">What your money sends</h2>
                    <table className="mt-3 w-full text-left text-[15px] tabular-nums md:mt-5 md:text-lg">
                        <thead>
                            <tr className="border-b text-[13px] text-muted-foreground">
                                <th scope="col" className="py-2.5 font-semibold">Top up</th>
                                {columns.map(([name]) => (
                                    <th key={name} scope="col" className="py-2.5 text-right font-semibold">{name}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {amounts.map((naira) => (
                                <tr key={naira} className="border-b">
                                    <th scope="row" className="py-3 font-bold">₦{number(naira)}</th>
                                    {columns.map(([name, kobo]) => (
                                        <td key={name} className="py-3 text-right">{number(Math.floor((naira * 100) / kobo))}</td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    <p className="mt-2.5 text-[13px] text-muted-foreground">Messages of one page each.</p>
                </section>
            )}

            <div className="grid gap-9 md:grid-cols-2 md:gap-16">
                <section>
                    <h2 className="text-[26px] font-extrabold md:text-4xl">Every account gets</h2>
                    <ul className="mt-3 flex flex-col gap-3 md:mt-5">
                        {included.map((item) => (
                            <li key={item} className="flex items-center gap-3 text-[15px] md:text-base">
                                <span className="flex size-7 shrink-0 items-center justify-center rounded-lg bg-success-bg text-success">
                                    <Check className="size-4" strokeWidth={2.5} />
                                </span>
                                {item}
                            </li>
                        ))}
                    </ul>
                </section>
                <section>
                    <h2 className="text-[26px] font-extrabold md:text-4xl">How it adds up</h2>
                    <dl className="mt-3 flex flex-col gap-4 md:mt-5">
                        {rules.map(([question, answer]) => (
                            <div key={question}>
                                <dt className="text-[15px] font-bold md:text-base">{question}</dt>
                                <dd className="text-sm text-muted-foreground md:text-base">{answer}</dd>
                            </div>
                        ))}
                    </dl>
                </section>
            </div>
            <StartPanel />
        </SiteLayout>
    );
}
