import { Button } from '@/components/ui/button';
import axios from 'axios';
import { useEffect, useState } from 'react';
import { formatNaira } from '../lib/money.js';
import { index as billingIndex } from '../routes/billing/index.ts';
import BrandIcon from './brand-icon.jsx';
import { quote as quoteRoute } from '../routes/campaigns/index.ts';

export default function CampaignCost({ data, error }) {
    const [quote, setQuote] = useState(null);

    const payload = JSON.stringify({
        route: data.route,
        message: data.message,
        spintax_message: data.spintax_message,
        recipient_type: data.recipient_type,
        tag_ids: data.tag_ids,
        phone_numbers: data.phone_numbers || null,
    });
    const ready =
        data.message &&
        (data.recipient_type === 'tags'
            ? data.tag_ids?.length > 0
            : data.phone_numbers?.length > 0);

    useEffect(() => {
        if (!ready) return;

        let stale = false;
        const load = () =>
            axios
                .post(quoteRoute().url, JSON.parse(payload))
                .then((response) => !stale && setQuote(response.data))
                .catch(
                    (e) =>
                        !stale &&
                        setQuote({ error: e.response?.data?.error ?? null }),
                );
        const timer = setTimeout(load, 500);
        // Top-up opens in another tab, so check again on the way back.
        window.addEventListener('focus', load);

        return () => {
            stale = true;
            clearTimeout(timer);
            window.removeEventListener('focus', load);
        };
    }, [payload, ready]);

    const shown = ready && quote && !quote.error ? quote : null;
    // The live figures already say what is missing, and stay up to date.
    const message = shown ? null : error || (ready && quote?.error);

    if (!shown && !message) return null;

    return (
        <div className="space-y-3 rounded-xl border bg-background p-4" aria-live="polite">
            {shown && (
                <>
                    <h3 className="flex items-center gap-2 text-lg font-bold">
                        <BrandIcon name="wallet" className="text-primary" />
                        Cost
                    </h3>
                    <dl className="grid grid-cols-[1fr_auto] gap-y-1 text-sm">
                        <dt className="text-muted-foreground">
                            {shown.recipients.toLocaleString()} recipients,{' '}
                            {shown.pages.toLocaleString()} pages at{' '}
                            {formatNaira(shown.price_per_page_kobo)}
                        </dt>
                        <dd className="text-right text-base font-bold tabular-nums">
                            {formatNaira(shown.total_kobo)}
                        </dd>
                        <dt className="text-muted-foreground">Wallet balance</dt>
                        <dd className="text-right">
                            {formatNaira(shown.balance_kobo)}
                        </dd>
                        {shown.shortfall_kobo > 0 && (
                            <>
                                <dt className="font-medium text-danger">
                                    You need
                                </dt>
                                <dd className="text-right font-medium text-danger">
                                    {formatNaira(shown.shortfall_kobo)} more
                                </dd>
                            </>
                        )}
                    </dl>
                    <p className="text-xs text-muted-foreground">
                        This is the most it can cost. Messages that fail or are
                        not delivered are refunded.
                    </p>
                </>
            )}
            {message && <p className="text-sm text-danger">{message}</p>}
            {(shown ? shown.shortfall_kobo > 0 : error) && (
                <Button asChild variant="outline" className="w-full sm:w-auto">
                    <a href={billingIndex().url} target="_blank" rel="noreferrer">
                        Top up wallet
                    </a>
                </Button>
            )}
        </div>
    );
}
