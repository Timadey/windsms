import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { Coins, ShoppingCart } from 'lucide-react';
import { useMemo, useState } from 'react';
import billing from '../../routes/billing/index.ts';

function findBand(bands, units) {
    if (!bands?.length || units < 1) return null;

    let matched = null;

    for (const band of bands) {
        if (units >= band.min_units) {
            matched = band;
        }
    }

    return matched;
}

export default function CreditPurchase({ bands, minimumPurchase }) {
    const [units, setUnits] = useState(100);

    const form = useForm({ units });

    const matchedBand = useMemo(() => findBand(bands, form.data.units), [bands, form.data.units]);

    const isValid = form.data.units >= (minimumPurchase || 1);
    const pricePerUnit = matchedBand?.price_per_unit ?? null;
    const totalAmount = pricePerUnit !== null ? form.data.units * Number(pricePerUnit) : null;

    const handleSubmit = () => {
        form.post(billing.purchase().url, {
            preserveScroll: true,
        });
    };

    return (
        <Card className="border-2 border-blue-500">
            <CardContent className="space-y-6 pt-6">
                <div className="flex items-center gap-2">
                    <Coins className="h-5 w-5 text-blue-600" />
                    <h3 className="text-xl font-bold">Buy SMS Credits</h3>
                </div>

                <div className="space-y-2">
                    <Label htmlFor="units" className="text-base font-semibold">
                        How many credits do you want to purchase?
                    </Label>
                    <div className="flex flex-wrap gap-3">
                        <Input
                            id="units"
                            type="number"
                            min={minimumPurchase || 1}
                            step="1"
                            placeholder="100"
                            value={form.data.units}
                            onChange={(e) => {
                                const value = parseInt(e.target.value, 10) || 0;
                                form.setData('units', value);
                                setUnits(value);
                            }}
                            className="text-lg"
                        />
                        <div className="flex gap-2">
                            {[100, 500, 1000, 5000].map((count) => (
                                <Button
                                    key={count}
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        form.setData('units', count);
                                        setUnits(count);
                                    }}
                                >
                                    {count.toLocaleString()}
                                </Button>
                            ))}
                        </div>
                    </div>
                    <p className="text-sm text-gray-500">
                        Minimum purchase is {minimumPurchase || 100} credits.
                    </p>
                </div>

                {form.data.units > 0 && (
                    <div className="space-y-2 rounded-lg bg-blue-50 p-4">
                        {matchedBand ? (
                            <>
                                <div className="flex justify-between text-sm">
                                    <span className="text-gray-600">
                                        Price per credit
                                    </span>
                                    <span className="font-semibold">
                                        ₦{Number(pricePerUnit).toFixed(2)}
                                    </span>
                                </div>
                                <div className="flex justify-between text-sm">
                                    <span className="text-gray-600">
                                        Quantity
                                    </span>
                                    <span className="font-semibold">
                                        {form.data.units.toLocaleString()}{' '}
                                        credits
                                    </span>
                                </div>
                                <div className="mt-2 flex items-center justify-between border-t border-blue-200 pt-3">
                                    <div>
                                        <p className="text-lg font-bold">
                                            Total Amount
                                        </p>
                                        <p className="text-sm text-gray-600">
                                            {form.data.units.toLocaleString()}{' '}
                                            credits will be added to your balance
                                        </p>
                                    </div>
                                    <p className="text-2xl font-bold text-blue-600">
                                        ₦{Number(totalAmount).toLocaleString(undefined, { minimumFractionDigits: 2 })}
                                    </p>
                                </div>
                            </>
                        ) : (
                            <p className="text-sm text-red-600">
                                {form.data.units < minimumPurchase
                                    ? `Minimum purchase is ${minimumPurchase} credits.`
                                    : 'No price band available for this quantity.'}
                            </p>
                        )}
                    </div>
                )}

                <div className="flex gap-3 pt-2">
                    <Button
                        type="button"
                        className="flex-1"
                        disabled={!isValid || !matchedBand || form.processing}
                        onClick={handleSubmit}
                    >
                        <ShoppingCart className="mr-2 h-4 w-4" />
                        {form.processing
                            ? 'Processing...'
                            : totalAmount !== null
                              ? `Pay ₦${Number(totalAmount).toLocaleString(undefined, { minimumFractionDigits: 2 })}`
                              : 'Continue to Payment'}
                    </Button>
                </div>

                <div className="space-y-1 text-xs text-gray-500">
                    <p>Credits are credited immediately after payment is confirmed.</p>
                    <p>Credits never expire and are used automatically when you send SMS.</p>
                </div>
            </CardContent>
        </Card>
    );
}
