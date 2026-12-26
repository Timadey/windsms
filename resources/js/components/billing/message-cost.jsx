import { formatNaira } from '../../lib/money.js';

export default function MessageCost({ log }) {
    if (!log.price_kobo) return '—';

    const refunded = log.billing_status === 'refunded';

    return (
        <span className="whitespace-nowrap">
            <span className={refunded ? 'text-gray-400 line-through' : ''}>
                {formatNaira(log.price_kobo)}
            </span>
            {refunded && (
                <span className="ml-1 text-xs text-green-600">refunded</span>
            )}
        </span>
    );
}
