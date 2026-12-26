import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { formatNaira, nairaToKobo } from '../../lib/money.js';
import billing from '../../routes/billing/index.ts';

const presets = [1000, 5000, 10000, 50000];

export default function WalletTopUp({ minimumKobo, prices }) {
    const [amount, setAmount] = useState('5000');
    const form = useForm({});
    const kobo = nairaToKobo(amount);
    const pages = prices.promotional
        ? Math.floor(kobo / prices.promotional)
        : null;

    const submit = (e) => {
        e.preventDefault();
        form.transform(() => ({ amount_kobo: kobo }));
        form.post(billing.topUp().url, { preserveScroll: true });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>Top up your wallet</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="space-y-4">
                    <div>
                        <Label htmlFor="amount">Amount (₦)</Label>
                        <Input
                            id="amount"
                            type="number"
                            inputMode="decimal"
                            min={minimumKobo / 100}
                            step="0.01"
                            value={amount}
                            onChange={(e) => setAmount(e.target.value)}
                            className="mt-1 text-lg"
                        />
                        <InputError
                            message={form.errors.amount_kobo}
                            className="mt-1"
                        />
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {presets.map((preset) => (
                            <Button
                                key={preset}
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() => setAmount(String(preset))}
                            >
                                ₦{preset.toLocaleString()}
                            </Button>
                        ))}
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {pages > 0 &&
                            `Enough for about ${pages.toLocaleString()} promotional SMS pages. `}
                        Minimum {formatNaira(minimumKobo)}.
                    </p>
                    <Button
                        type="submit"
                        className="w-full"
                        disabled={form.processing || kobo < minimumKobo}
                    >
                        {form.processing
                            ? 'Opening Paystack…'
                            : `Pay ${formatNaira(kobo)}`}
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}
