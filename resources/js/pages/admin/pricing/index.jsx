import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { formatNaira, nairaToKobo } from '../../../lib/money.js';

const routes = [
    { key: 'promotional', label: 'Promotional' },
    { key: 'corporate', label: 'Corporate' },
];

// Same rounding as the server: up to the next whole kobo.
const priceFor = (costKobo, basisPoints) =>
    Math.ceil((costKobo * (10000 + basisPoints)) / 10000);

export default function Pricing({ costs, markupBasisPoints, alerts, margins }) {
    const form = useForm({
        promotional: costs.promotional ? costs.promotional / 100 : '',
        corporate: costs.corporate ? costs.corporate / 100 : '',
        markup: markupBasisPoints / 100,
    });
    const basisPoints = Math.round((parseFloat(form.data.markup) || 0) * 100);

    const submit = (e) => {
        e.preventDefault();
        form.transform((data) => ({
            promotional_cost_kobo: nairaToKobo(data.promotional),
            corporate_cost_kobo: nairaToKobo(data.corporate),
            markup_basis_points: basisPoints,
        }));
        form.post('/admin/pricing', { preserveScroll: true });
    };

    const answer = (alert, action) =>
        router.post(
            `/admin/pricing/alerts/${alert.id}/${action}`,
            { observed_kobo: alert.observed_kobo },
            { preserveScroll: true, preserveState: false },
        );

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Admin', href: '#' },
                { title: 'SMS pricing', href: '/admin/pricing' },
            ]}
        >
            <Head title="SMS pricing" />
            <div className="mx-auto w-full max-w-4xl space-y-4 p-4 sm:space-y-6 sm:p-6">
                {alerts.map((alert) => (
                    <div
                        key={alert.id}
                        className="space-y-3 rounded-lg border border-warning/25 bg-warning-bg p-4 text-sm text-warning"
                    >
                        <p>
                            <strong className="capitalize">{alert.route}:</strong>{' '}
                            {alert.provider} now charges{' '}
                            <strong>{formatNaira(alert.observed_kobo)}</strong> per
                            page. You entered {formatNaira(alert.expected_kobo)}.
                            With your markup, users would pay{' '}
                            <strong>{formatNaira(alert.new_price_kobo)}</strong>.
                        </p>
                        <div className="flex flex-wrap gap-2">
                            <Button size="sm" onClick={() => answer(alert, 'confirm')}>
                                Use {formatNaira(alert.observed_kobo)}
                            </Button>
                            <Button size="sm" variant="outline" onClick={() => answer(alert, 'dismiss')}>
                                Keep {formatNaira(alert.expected_kobo)}
                            </Button>
                        </div>
                    </div>
                ))}

                <Card>
                    <CardHeader>
                        <CardTitle>Price per SMS page</CardTitle>
                        <CardDescription>
                            Users pay the supplier's cost plus your markup, rounded
                            up to the next kobo. A route cannot be used until its
                            cost is entered.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-3">
                                {routes.map(({ key, label }) => (
                                    <div key={key}>
                                        <Label htmlFor={key}>{label} cost (₦)</Label>
                                        <Input
                                            id={key}
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            value={form.data[key]}
                                            onChange={(e) => form.setData(key, e.target.value)}
                                            className="mt-1"
                                        />
                                        <InputError message={form.errors[`${key}_cost_kobo`]} className="mt-1" />
                                    </div>
                                ))}
                                <div>
                                    <Label htmlFor="markup">Markup (%)</Label>
                                    <Input
                                        id="markup"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={form.data.markup}
                                        onChange={(e) => form.setData('markup', e.target.value)}
                                        className="mt-1"
                                    />
                                    <InputError message={form.errors.markup_basis_points} className="mt-1" />
                                </div>
                            </div>
                            <table className="w-full text-sm tabular-nums">
                                <thead>
                                    <tr className="border-b text-left text-muted-foreground">
                                        <th className="py-2 font-medium">Route</th>
                                        <th className="py-2 text-right font-medium">Users pay</th>
                                        <th className="py-2 text-right font-medium">Your profit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {routes.map(({ key, label }) => {
                                        const cost = nairaToKobo(form.data[key]);
                                        const price = priceFor(cost, basisPoints);

                                        return (
                                            <tr key={key} className="border-b last:border-0">
                                                <td className="py-2">{label}</td>
                                                <td className="py-2 text-right font-medium">
                                                    {cost > 0 ? formatNaira(price) : 'Not set'}
                                                </td>
                                                <td className="py-2 text-right text-success">
                                                    {cost > 0 ? formatNaira(price - cost) : '—'}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                            <Button disabled={form.processing}>Save prices</Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Profit, last 30 days</CardTitle>
                        <CardDescription>
                            After refunds, for messages where the supplier told us
                            its cost. Payment fees are not included.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        {margins.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Nothing sent yet.</p>
                        ) : (
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-muted-foreground">
                                        <th className="py-2 pr-4 font-medium">Route</th>
                                        <th className="hidden py-2 pr-4 font-medium sm:table-cell">Supplier</th>
                                        <th className="hidden py-2 pr-4 text-right font-medium sm:table-cell">Pages</th>
                                        <th className="py-2 pr-4 text-right font-medium">Charged</th>
                                        <th className="py-2 pr-4 text-right font-medium">Cost</th>
                                        <th className="py-2 text-right font-medium">Profit</th>
                                    </tr>
                                </thead>
                                <tbody className="tabular-nums">
                                    {margins.map((row) => {
                                        const profit = row.revenue_kobo - row.cost_kobo;

                                        return (
                                            <tr key={`${row.route}-${row.provider}`} className="border-b last:border-0">
                                                <td className="py-2 pr-4 capitalize">{row.route}</td>
                                                <td className="hidden py-2 pr-4 sm:table-cell">{row.provider}</td>
                                                <td className="hidden py-2 pr-4 text-right sm:table-cell">{row.pages.toLocaleString()}</td>
                                                <td className="py-2 pr-4 text-right">{formatNaira(row.revenue_kobo)}</td>
                                                <td className="py-2 pr-4 text-right">{formatNaira(row.cost_kobo)}</td>
                                                <td className={`py-2 text-right font-medium ${profit < 0 ? 'text-danger' : 'text-success'}`}>
                                                    {profit < 0 && '−'}
                                                    {formatNaira(Math.abs(profit))}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
