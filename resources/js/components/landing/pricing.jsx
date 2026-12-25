import { Check, Coins, Infinity as InfinityIcon } from "lucide-react";

export default function Pricing({ creditBands = [] }) {
    const sortedBands = [...creditBands].sort((a, b) => a.min_units - b.min_units);

    const bandRanges = sortedBands.map((band, idx) => {
        const next = sortedBands[idx + 1];
        const range = next
            ? `${band.min_units.toLocaleString()} – ${(next.min_units - 1).toLocaleString()}`
            : `${band.min_units.toLocaleString()}+`;

        return { ...band, range };
    });

    const features = [
        'Bulk SMS campaigns',
        'Personalized and spintax messages',
        'Subscriber and tag management',
        'Custom sender IDs',
        'AI message mixer',
        'Full API access',
    ];

    return (
        <section
            id="pricing"
            className="relative bg-white py-24 dark:bg-[#0a0a0a]"
        >
            <div className="mx-auto w-full max-w-5xl px-4 text-center">
                <h2 className="text-3xl font-semibold text-[#1b1b18] md:text-4xl dark:text-white">
                    Pricing that works
                </h2>
                <p className="mt-3 text-lg text-gray-600 dark:text-gray-400">
                    Buy SMS credits at bulk rates. The more you buy, the less
                    you pay per credit.
                </p>

                <div className="mt-12 grid gap-6 lg:grid-cols-[1.2fr_1fr]">
                    {/* Credit bands table */}
                    <div className="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800">
                        <table className="w-full text-left">
                            <thead>
                                <tr className="border-b bg-gray-50 text-sm text-gray-500 dark:bg-[#111111] dark:text-gray-400">
                                    <th className="px-6 py-4 font-medium">
                                        Credits Purchased
                                    </th>
                                    <th className="px-6 py-4 font-medium">
                                        Price per Credit
                                    </th>
                                    <th className="px-6 py-4 text-right font-medium">
                                        Example Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {bandRanges.length > 0 ? (
                                    bandRanges.map((band) => (
                                        <tr
                                            key={band.id}
                                            className="border-b border-gray-100 last:border-0 dark:border-gray-800"
                                        >
                                            <td className="px-6 py-4 font-medium text-gray-900 dark:text-white">
                                                {band.range} credits
                                            </td>
                                            <td className="px-6 py-4 text-gray-700 dark:text-gray-300">
                                                ₦
                                                {Number(
                                                    band.price_per_unit,
                                                ).toFixed(2)}
                                            </td>
                                            <td className="px-6 py-4 text-right font-semibold text-sky-600">
                                                ₦
                                                {Number(
                                                    band.min_units *
                                                        band.price_per_unit,
                                                ).toLocaleString(undefined, {
                                                    minimumFractionDigits: 2,
                                                    maximumFractionDigits: 2,
                                                })}
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td
                                            colSpan="3"
                                            className="px-6 py-8 text-center text-gray-500"
                                        >
                                            Pricing is being configured.
                                            Please check back soon.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Everything included */}
                    <div className="flex flex-col rounded-2xl border border-sky-500 bg-sky-50 p-8 text-left dark:bg-sky-900/10">
                        <div className="flex items-center gap-3">
                            <Coins className="h-6 w-6 text-sky-600" />
                            <h3 className="text-xl font-semibold text-[#1b1b18] dark:text-white">
                                Every account includes
                            </h3>
                        </div>
                        <ul className="mt-6 flex flex-col gap-3">
                            {features.map((feature) => (
                                <li
                                    key={feature}
                                    className="flex items-center gap-2 text-gray-700 dark:text-gray-300"
                                >
                                    <Check className="h-4 w-4 flex-shrink-0 text-sky-500" />
                                    {feature}
                                </li>
                            ))}
                        </ul>
                        <div className="mt-8 flex items-center gap-2 rounded-lg bg-white/60 px-4 py-3 text-sm text-gray-600 dark:bg-black/20 dark:text-gray-300">
                            <InfinityIcon className="h-4 w-4 flex-shrink-0 text-sky-500" />
                            Credits never expire.
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
