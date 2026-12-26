import { Check, Coins, Infinity as InfinityIcon } from "lucide-react";
import { formatNaira } from '../../lib/money.js';

const routes = [
    {
        key: 'promotional',
        name: 'Promotional',
        use: 'Marketing and general messages',
    },
    {
        key: 'corporate',
        name: 'Corporate',
        use: 'OTPs, alerts and transactional messages. Also reaches DND numbers',
    },
];

export default function Pricing({ prices = {} }) {
    const priced = routes.filter((route) => prices[route.key]);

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
                    Top up in Naira and pay per SMS page. Messages that are not
                    delivered are refunded.
                </p>

                <div className="mt-12 grid gap-6 lg:grid-cols-[1.2fr_1fr]">
                    <div className="overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800">
                        <table className="w-full text-left">
                            <thead>
                                <tr className="border-b bg-gray-50 text-sm text-gray-500 dark:bg-[#111111] dark:text-gray-400">
                                    <th className="px-6 py-4 font-medium">
                                        Route
                                    </th>
                                    <th className="px-6 py-4 text-right font-medium">
                                        Price per page
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {priced.map((route) => (
                                    <tr
                                        key={route.key}
                                        className="border-b border-gray-100 last:border-0 dark:border-gray-800"
                                    >
                                        <td className="px-6 py-4">
                                            <span className="font-medium text-gray-900 dark:text-white">
                                                {route.name}
                                            </span>
                                            <span className="block text-sm text-gray-500">
                                                {route.use}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-right text-lg font-semibold text-sky-600">
                                            {formatNaira(prices[route.key])}
                                        </td>
                                    </tr>
                                ))}
                                {priced.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan="2"
                                            className="px-6 py-8 text-center text-gray-500"
                                        >
                                            Pricing is being configured. Please
                                            check back soon.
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
                            Your balance never expires.
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}
