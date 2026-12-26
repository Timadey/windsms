import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Link } from '@inertiajs/react';
import { formatNaira } from '../../lib/money.js';
import { show as campaignShow } from '../../routes/campaigns/index.ts';
import Pagination from '../pagination.jsx';

export default function WalletHistory({ entries }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Transaction history</CardTitle>
            </CardHeader>
            <CardContent>
                {entries.data.length === 0 ? (
                    <p className="py-8 text-center text-sm text-muted-foreground">
                        No transactions yet. Top up to start sending.
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-muted-foreground">
                                        <th className="hidden py-2 pr-4 font-medium sm:table-cell">Date</th>
                                        <th className="py-2 pr-4 font-medium">Details</th>
                                        <th className="py-2 text-right font-medium sm:pr-4">Amount</th>
                                        <th className="hidden py-2 text-right font-medium sm:table-cell">Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {entries.data.map((entry) => (
                                        <tr key={entry.id} className="border-b last:border-0">
                                            <td className="hidden py-3 pr-4 whitespace-nowrap text-muted-foreground sm:table-cell">
                                                {new Date(entry.created_at).toLocaleString()}
                                            </td>
                                            <td className="py-3 pr-4">
                                                {entry.campaign_id ? (
                                                    <Link
                                                        href={campaignShow(entry.campaign_id).url}
                                                        className="hover:underline"
                                                    >
                                                        {entry.description}
                                                    </Link>
                                                ) : (
                                                    entry.description
                                                )}
                                                <span className="block text-xs text-muted-foreground sm:hidden">
                                                    {new Date(entry.created_at).toLocaleString()}
                                                </span>
                                            </td>
                                            <td
                                                className={`py-3 text-right font-medium sm:pr-4 whitespace-nowrap tabular-nums ${
                                                    entry.amount_kobo > 0 ? 'text-success' : ''
                                                }`}
                                            >
                                                {entry.amount_kobo > 0 ? '+' : '−'}
                                                {formatNaira(Math.abs(entry.amount_kobo))}
                                                <span className="block text-xs font-normal text-muted-foreground sm:hidden">
                                                    Bal. {formatNaira(entry.balance_after_kobo)}
                                                </span>
                                            </td>
                                            <td className="hidden py-3 text-right whitespace-nowrap text-muted-foreground tabular-nums sm:table-cell">
                                                {formatNaira(entry.balance_after_kobo)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Pagination links={entries.links} />
                    </>
                )}
            </CardContent>
        </Card>
    );
}
