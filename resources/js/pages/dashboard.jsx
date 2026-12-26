import BrandIcon from '@/components/brand-icon';
import Kito from '@/components/kito';
import AccountMenu from '@/components/phone/account-menu';
import ActionRow from '@/components/phone/action-row';
import { BluePanel } from '@/components/phone/breeze';
import CampaignRow, { number } from '@/components/phone/campaign-row';
import { Button } from '@/components/ui/button';
import PhoneLayout from '@/layouts/phone-layout';
import { Link, usePage } from '@inertiajs/react';
import { formatNaira } from '../lib/money.js';
import topUp from '../routes/billing/top-up/index.ts';
import campaignRoutes from '../routes/campaigns/index.ts';
import senderIds from '../routes/sender-ids/index.ts';
import subscribers from '../routes/subscribers/index.ts';

function greeting() {
    const hour = Number(
        new Date().toLocaleString('en-GB', { hour: '2-digit', hour12: false, timeZone: 'Africa/Lagos' }),
    );
    if (hour < 12) return 'Good morning';
    return hour < 17 ? 'Good afternoon' : 'Good evening';
}

const senderIdHint = {
    pending: 'Requested. We approve it in 24 to 72 hours',
    approved: 'Approved',
};

function Checklist({ setup }) {
    const steps = [setup.wallet, setup.contacts, Boolean(setup.sender_id)];

    return (
        <section className="rounded-2xl border bg-card px-4 pt-3.5 pb-1.5">
            <div className="mb-1 flex items-center justify-between">
                <h2 className="font-sans text-[15px] font-bold tracking-normal">Get set up</h2>
                <span className="text-[13px] text-muted-foreground">
                    {steps.filter(Boolean).length} of 3 done
                </span>
            </div>
            <ActionRow
                icon={<BrandIcon name="top-up" className="size-[22px]" />}
                title="Top up your wallet"
                hint="Card, transfer or USSD"
                href={topUp.create().url}
                done={setup.wallet}
            />
            <ActionRow
                icon={<BrandIcon name="contacts" className="size-[22px]" />}
                title="Add your customers"
                hint="From your phone, a file or paste"
                href={subscribers.index().url}
                done={setup.contacts}
            />
            <ActionRow
                icon={<BrandIcon name="sender-id" className="size-[22px]" />}
                title="Request your sender ID"
                hint={senderIdHint[setup.sender_id] ?? 'We approve it in 24 to 72 hours'}
                href={setup.sender_id ? senderIds.index().url : senderIds.create().url}
                done={Boolean(setup.sender_id)}
            />
        </section>
    );
}

export default function Dashboard({ balanceKobo, pricePerPage, month, setup, campaigns }) {
    const { user } = usePage().props.auth;
    const name = user.business_name || user.name;
    const settingUp = !(setup.wallet && setup.contacts && setup.sender_id);
    const started = campaigns.length > 0;
    const messages = pricePerPage ? Math.floor(balanceKobo / pricePerPage) : null;

    return (
        <PhoneLayout title="Home" heading={null} tab="home" className="gap-4 pt-4">
            <div className="flex items-center justify-between">
                <div className="min-w-0">
                    <p className="text-[13px] text-muted-foreground">
                        {started ? greeting() : `Welcome, ${user.name.split(' ')[0]}`}
                    </p>
                    <h1 className="truncate text-[22px] leading-tight font-extrabold">{name}</h1>
                </div>
                <AccountMenu name={name} />
            </div>

            <BluePanel>
                <p className="text-[13px] text-mist">Wallet balance</p>
                <p className="my-0.5 font-display text-[32px] leading-tight font-extrabold tracking-tight tabular-nums">
                    {formatNaira(balanceKobo)}
                </p>
                <p className="text-[13px] text-mist">
                    {balanceKobo > 0 && messages !== null
                        ? `About ${number(messages)} offer messages`
                        : `Top up to send your ${started ? 'next' : 'first'} campaign`}
                </p>
                {balanceKobo > 0 ? (
                    <div className="mt-4 grid grid-cols-2 gap-2">
                        <Button
                            asChild
                            size="xl"
                            className="border-[1.5px] border-white bg-transparent text-white hover:bg-white/10"
                        >
                            <Link href={topUp.create().url}>Top up</Link>
                        </Button>
                        <Button asChild size="xl" variant="onBlue">
                            <Link href={campaignRoutes.create().url}>New campaign</Link>
                        </Button>
                    </div>
                ) : (
                    <Button asChild size="xl" variant="onBlue" className="mt-4 w-full">
                        <Link href={topUp.create().url}>
                            <BrandIcon name="top-up" />
                            Top up wallet
                        </Link>
                    </Button>
                )}
            </BluePanel>

            {settingUp && <Checklist setup={setup} />}

            {started ? (
                <>
                    <dl className="grid grid-cols-2 divide-x rounded-[14px] border bg-card">
                        <div className="p-3">
                            <dt className="text-xs text-muted-foreground">Sent this month</dt>
                            <dd className="font-display text-xl font-bold tabular-nums">{number(month.sent)}</dd>
                        </div>
                        <div className="p-3">
                            <dt className="text-xs text-muted-foreground">Delivered</dt>
                            <dd className="font-display text-xl font-bold tabular-nums">
                                {month.delivered_percent === null ? 'None yet' : `${month.delivered_percent}%`}
                            </dd>
                        </div>
                    </dl>
                    <section>
                        <div className="flex items-center justify-between">
                            <h2 className="font-sans text-[15px] font-bold tracking-normal">Recent campaigns</h2>
                            <Link
                                href={campaignRoutes.index().url}
                                className="flex min-h-11 items-center text-[13px] font-bold text-primary underline"
                            >
                                See all
                            </Link>
                        </div>
                        <ul>
                            {campaigns.map((campaign) => (
                                <CampaignRow key={campaign.id} campaign={campaign} short />
                            ))}
                        </ul>
                    </section>
                </>
            ) : (
                <div className="flex items-center gap-3 p-1">
                    <Kito pose="hello" className="w-16" />
                    <div>
                        <h2 className="font-sans text-[15px] font-bold tracking-normal">No campaigns yet</h2>
                        <p className="text-[13px] text-muted-foreground">
                            Your first message is one breeze away. Write it, pick your customers and send.
                        </p>
                    </div>
                </div>
            )}
        </PhoneLayout>
    );
}
