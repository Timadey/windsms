import { Button } from '@/components/ui/button';
import { Link, router } from '@inertiajs/react';
import { formatNaira } from '../lib/money.js';
import { index as billingIndex } from '../routes/billing/index.ts';
import { restart as campaignRestart } from '../routes/campaigns/index.ts';
import Kito from './kito.jsx';

function Panel({ pose, title, children, tone = 'bg-muted', actions = null }) {
    return (
        <div
            className={`mb-4 flex items-center gap-4 rounded-2xl border p-4 sm:mb-6 sm:px-6 ${tone}`}
        >
            <Kito pose={pose} className="w-16 sm:w-20" />
            <div className="min-w-0 flex-1">
                <h2 className="text-lg font-bold">{title}</h2>
                <p className="mt-1 text-sm">{children}</p>
                {actions && (
                    <div className="mt-3 flex flex-wrap gap-2">{actions}</div>
                )}
            </div>
        </div>
    );
}

/** Where the campaign stands right now, and what the user can do about it. */
export default function CampaignMoment({ campaign, unpaid, live }) {
    const sent = campaign.sent_count.toLocaleString();
    const people = campaign.sent_count === 1 ? 'person' : 'people';

    if (campaign.status === 'completed' && campaign.sent_count > 0) {
        return (
            <Panel
                pose="sent"
                title="Your campaign is out"
                tone="border-sun bg-sun text-ink"
            >
                Sent to {sent} {people}.
                {live && ' Delivery reports keep updating below.'}
            </Panel>
        );
    }

    if (campaign.status === 'processing') {
        return (
            <Panel pose="sending" title="Sending now">
                {sent} of {campaign.total_recipients.toLocaleString()} sent so
                far. You can leave this page.
            </Panel>
        );
    }

    if (campaign.status === 'scheduled') {
        return (
            <Panel pose="waiting" title="Waiting to go out">
                {campaign.dispatch_at &&
                    `Goes out ${new Date(campaign.dispatch_at).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })}. `}
                Keep enough in your wallet to cover it.
            </Panel>
        );
    }

    if (campaign.status === 'paused') {
        const short = unpaid?.shortfall_kobo > 0;

        return (
            <Panel
                pose={short ? 'running-low' : 'waiting'}
                title="Not sent yet"
                tone="border-warning/25 bg-warning-bg"
                actions={
                    <>
                        {short && (
                            <Button asChild>
                                <Link href={billingIndex().url}>
                                    Top up wallet
                                </Link>
                            </Button>
                        )}
                        <Button
                            variant={short ? 'outline' : 'default'}
                            disabled={short}
                            onClick={() =>
                                router.post(campaignRestart(campaign.id).url)
                            }
                        >
                            Send now
                        </Button>
                    </>
                }
            >
                {short
                    ? `It costs ${formatNaira(unpaid.total_kobo)} and your wallet has ${formatNaira(unpaid.balance_kobo)}, so you need ${formatNaira(unpaid.shortfall_kobo)} more.`
                    : unpaid
                      ? `Your wallet now covers its cost of ${formatNaira(unpaid.total_kobo)}.`
                      : 'It stopped before it finished. Sending again only messages people who have not been sent to yet.'}
            </Panel>
        );
    }

    if (campaign.status === 'failed' || campaign.status === 'completed') {
        return (
            <Panel
                pose="oops"
                title="This campaign did not go out"
                tone="border-danger/25 bg-danger-bg"
            >
                None of the messages could be sent, and you were not charged for
                them. The reasons are listed below.
            </Panel>
        );
    }

    return null;
}
