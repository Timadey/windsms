import BrandIcon from '@/components/brand-icon';
import Kito from '@/components/kito';
import { number } from '@/components/phone/campaign-row';
import { Summary, SummaryRow } from '@/components/phone/summary';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { dashboard } from '@/routes';
import { Link, router } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
import { useEffect, useState } from 'react';
import { formatNaira } from '../../lib/money.js';
import topUp from '../../routes/billing/top-up/index.ts';
import campaigns from '../../routes/campaigns/index.ts';

const whole = (kobo) => formatNaira(kobo).replace(/\.00$/, '');

function Waiting({ payment }) {
    const [checking, setChecking] = useState(false);

    useEffect(() => {
        const timer = setInterval(() => {
            if (!document.hidden) router.reload({ showProgress: false });
        }, 5000);
        return () => clearInterval(timer);
    }, []);

    return (
        <>
            <div className="flex flex-1 flex-col items-center justify-center gap-3.5">
                <Kito pose="waiting" className="w-[150px]" />
                <h1 className="text-[28px] font-extrabold">Finishing your payment</h1>
                <p className="max-w-[300px] text-[15px] text-muted-foreground">
                    Complete the {formatNaira(payment.total_kobo)} payment on the payment page.{' '}
                    {whole(payment.amount_kobo)} lands in your wallet as soon as the payment is confirmed.
                </p>
                <p role="status" className="flex items-center gap-2 rounded-full bg-muted px-3.5 py-2.5 text-sm font-bold text-primary">
                    <span className="size-2 animate-pulse rounded-full bg-primary motion-reduce:animate-none" />
                    Waiting for your payment
                </p>
            </div>
            <div className="flex w-full flex-col gap-2.5 pt-4">
                <Button
                    size="xl"
                    variant="outline"
                    disabled={checking}
                    onClick={() =>
                        router.reload({
                            onStart: () => setChecking(true),
                            onFinish: () => setChecking(false),
                        })
                    }
                >
                    {checking ? <Spinner /> : <RefreshCw />}
                    I've paid, check again
                </Button>
                <Link
                    href={retry(payment)}
                    className="flex min-h-11 items-center justify-center text-sm font-bold text-primary"
                >
                    Cancel and go back
                </Link>
            </div>
        </>
    );
}

const retry = (payment) =>
    topUp.create({ query: { amount: payment.amount_kobo, return: payment.return_to ?? undefined } }).url;

function Received({ payment, newBalanceKobo, messages, next }) {
    return (
        <>
            <div className="flex w-full flex-1 flex-col items-center justify-center gap-3.5">
                <Kito pose="sent" className="w-40" />
                <h1 className="text-[34px] leading-tight font-extrabold tabular-nums">
                    {whole(payment.amount_kobo)} added
                </h1>
                <p className="text-[15px] text-muted-foreground">
                    {messages > 0 && `That's about ${number(messages)} promo messages. `}You're good to go.
                </p>
                <Summary>
                    <SummaryRow label="New balance">{formatNaira(newBalanceKobo)}</SummaryRow>
                    <SummaryRow label="You paid">
                        {formatNaira(payment.total_kobo)}
                        {payment.fee_kobo > 0 && ` (${formatNaira(payment.fee_kobo)} fee)`}
                    </SummaryRow>
                    {payment.paid_with && <SummaryRow label="Paid with">{payment.paid_with}</SummaryRow>}
                    <SummaryRow label="Reference">{payment.reference}</SummaryRow>
                </Summary>
            </div>
            <div className="flex w-full flex-col gap-2.5 pt-4">
                <Button asChild size="xl">
                    <Link href={next?.url ?? campaigns.create().url}>
                        <BrandIcon name="send" />
                        {next?.label ?? 'Start a campaign'}
                    </Link>
                </Button>
                <Button asChild size="xl" variant="ghost" className="text-primary">
                    <Link href={dashboard()}>Back home</Link>
                </Button>
            </div>
        </>
    );
}

function Failed({ payment }) {
    return (
        <>
            <div className="flex flex-1 flex-col items-center justify-center gap-3.5">
                <Kito pose="oops" className="w-[150px]" />
                <h1 className="text-[28px] font-extrabold">That payment didn't go through</h1>
                <p className="max-w-[300px] text-[15px] text-muted-foreground">
                    Nothing was added to your wallet. If your bank took the money, it normally comes back by
                    itself. Your reference is <strong className="text-foreground">{payment.reference}</strong>.
                </p>
            </div>
            <div className="flex w-full flex-col gap-2.5 pt-4">
                <Button asChild size="xl">
                    <Link href={retry(payment)}>Try again</Link>
                </Button>
                <Button asChild size="xl" variant="ghost" className="text-primary">
                    <Link href={dashboard()}>Back home</Link>
                </Button>
            </div>
        </>
    );
}

export default function Payment(props) {
    const { state } = props.payment;
    const View = { waiting: Waiting, done: Received, failed: Failed }[state];
    const title = { waiting: 'Finishing your payment', done: 'Money added', failed: 'Payment failed' }[state];

    return (
        <PhoneLayout title={title} heading={null} className="items-center pt-6 text-center">
            <View {...props} />
        </PhoneLayout>
    );
}
