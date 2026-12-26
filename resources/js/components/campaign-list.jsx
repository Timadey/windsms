import StatusBadge from '@/components/status-badge';
import { Link } from '@inertiajs/react';
import { show as campaignShow } from '../routes/campaigns/index.ts';

const count = (value) => Number(value ?? 0).toLocaleString();

/** Campaigns as tappable rows: readable on a phone, and wide on a desktop. */
export default function CampaignList({ campaigns }) {
    return (
        <ul className="divide-y">
            {campaigns.map((campaign) => (
                <li key={campaign.id}>
                    <Link
                        href={campaignShow(campaign.id).url}
                        className="flex items-center justify-between gap-3 px-4 py-3 outline-none hover:bg-background focus-visible:bg-background sm:px-6"
                    >
                        <span className="min-w-0">
                            <span className="block truncate font-semibold">
                                {campaign.name}
                            </span>
                            <span className="mt-0.5 block text-sm text-muted-foreground">
                                {count(campaign.sent_count)} sent
                                {campaign.total_recipients > 0 &&
                                    ` of ${count(campaign.total_recipients)}`}
                                {campaign.failed_count > 0 && (
                                    <span className="text-danger">
                                        , {count(campaign.failed_count)} failed
                                    </span>
                                )}
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                {campaign.is_recurring ? 'Repeats, next ' : ''}
                                {new Date(
                                    campaign.dispatch_at ?? campaign.created_at,
                                ).toLocaleString([], {
                                    dateStyle: 'medium',
                                    timeStyle: 'short',
                                })}
                            </span>
                        </span>
                        <StatusBadge status={campaign.status} />
                    </Link>
                </li>
            ))}
        </ul>
    );
}
