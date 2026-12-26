import { number } from '@/components/phone/campaign-row';
import { Summary, SummaryRow } from '@/components/phone/summary';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { cn } from '@/lib/utils';
import { useForm } from '@inertiajs/react';
import { formatNaira } from '../../lib/money.js';
import { paystackFee } from '../../lib/paystack-fee.js';
import billing from '../../routes/billing/index.ts';
import topUp from '../../routes/billing/top-up/index.ts';

const presets = [2000, 5000, 10000, 20000];

export default function TopUp({ balanceKobo, pricePerPage, fee, minimumKobo, maximumKobo, amountKobo, returnTo }) {
    const form = useForm({
        amount: amountKobo ? String(Math.ceil(amountKobo / 100)) : '10000',
    });
    const naira = Number(form.data.amount) || 0;
    const kobo = naira * 100;
    const feeKobo = paystackFee(kobo, fee);
    const messages = pricePerPage ? Math.floor(kobo / pricePerPage) : 0;
    const outOfRange =
        kobo < minimumKobo
            ? `The smallest top up is ${formatNaira(minimumKobo)}.`
            : kobo > maximumKobo
              ? `The largest top up is ${formatNaira(maximumKobo)}.`
              : null;
    const problem = form.errors.amount_kobo ?? (naira > 0 ? outOfRange : null);

    const submit = (e) => {
        e.preventDefault();
        form.transform(() => ({ amount_kobo: kobo, return_to: returnTo }));
        form.post(topUp.store().url, { preserveScroll: true });
    };

    return (
        <PhoneLayout
            title="Top up wallet"
            back={billing.index().url}
            className="gap-[18px] pt-2"
            footer={
                <Button form="top-up" size="xl" disabled={form.processing || Boolean(outOfRange)}>
                    {form.processing && <Spinner />}
                    Continue
                </Button>
            }
        >
            <p className="text-sm text-muted-foreground tabular-nums">
                Balance now: <strong className="text-foreground">{formatNaira(balanceKobo)}</strong>
            </p>
            <form id="top-up" onSubmit={submit} className="flex flex-col gap-[18px]">
                <div className="flex flex-col gap-1.5">
                    <label htmlFor="amount" className="text-[13px] font-semibold text-muted-foreground">
                        How much?
                    </label>
                    <div className="flex items-baseline gap-1 border-b-2 border-primary pb-1.5 font-display font-extrabold">
                        <span className="text-4xl text-muted-foreground">₦</span>
                        <input
                            id="amount"
                            inputMode="numeric"
                            autoComplete="off"
                            value={naira ? naira.toLocaleString() : ''}
                            onChange={(e) => {
                                form.clearErrors();
                                form.setData('amount', e.target.value.replace(/\D/g, '').slice(0, 9));
                            }}
                            aria-describedby="amount-note"
                            aria-invalid={problem ? true : undefined}
                            className="min-w-0 flex-1 bg-transparent text-[44px] leading-tight tabular-nums outline-none"
                        />
                    </div>
                    <p
                        id="amount-note"
                        role={problem ? 'alert' : undefined}
                        className={cn('min-h-5 text-sm font-bold tabular-nums', problem ? 'text-danger' : 'text-success')}
                    >
                        {problem ?? (messages > 0 && `About ${number(messages)} offer messages`)}
                    </p>
                </div>

                <div className="grid grid-cols-2 gap-2.5">
                    {presets.map((preset) => {
                        const chosen = preset === naira;
                        return (
                            <button
                                key={preset}
                                type="button"
                                aria-pressed={chosen}
                                onClick={() => form.setData('amount', String(preset))}
                                className={cn(
                                    'min-h-13 rounded-xl text-base font-bold tabular-nums',
                                    chosen
                                        ? 'border-2 border-primary bg-muted text-primary'
                                        : 'border-[1.5px] border-input bg-card',
                                )}
                            >
                                ₦{preset.toLocaleString()}
                            </button>
                        );
                    })}
                </div>
            </form>

            <Summary className="py-1">
                <SummaryRow label="Goes into your wallet">{formatNaira(kobo)}</SummaryRow>
                <SummaryRow label="Provider fee">{formatNaira(feeKobo)}</SummaryRow>
                <SummaryRow label="You pay" strong>{formatNaira(kobo + feeKobo)}</SummaryRow>
            </Summary>
        </PhoneLayout>
    );
}
