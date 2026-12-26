import { Link } from '@inertiajs/react';
import { formatDay, formatWhen } from '../../lib/when.js';
import { show } from '../../routes/campaigns/index.ts';
import Chip from './chip.jsx';

export const stages = {
    sending: { label: 'Sending', tone: 'blue' },
    done: { label: 'Done', tone: 'green' },
    scheduled: { label: 'Scheduled', tone: 'amber' },
    repeats: { label: 'Repeats', tone: 'grey' },
    paused: { label: 'Not sent', tone: 'amber' },
    failed: { label: 'Failed', tone: 'red' },
    draft: { label: 'Draft', tone: 'grey' },
};

export const number = (value) => Number(value ?? 0).toLocaleString();

const people = (count) => `${number(count)} ${count === 1 ? 'person' : 'people'}`;

function repeats({ recurrence_type: type, at }) {
    const day = new Date(at);
    const every = {
        daily: 'Every day',
        weekly: `Every ${day.toLocaleDateString('en-GB', { weekday: 'long', timeZone: 'Africa/Lagos' })}`,
        monthly: 'Every month',
    }[type];

    return `${every ?? 'Repeats'} · next ${formatDay(at)}`;
}

function detail(campaign, short) {
    const { stage, at } = campaign;

    if (stage === 'repeats') return repeats(campaign);
    if (stage === 'scheduled') {
        return `${formatWhen(at)}${short ? '' : ` · ${people(campaign.total_recipients)}`}`;
    }
    if (stage === 'paused') return `${people(campaign.total_recipients)} · tap to finish`;

    const delivered = `${number(campaign.delivered_count)} of ${number(campaign.total_recipients)} delivered`;
    return short ? delivered : `${formatWhen(at)} · ${delivered}`;
}

export default function CampaignRow({ campaign, short = false }) {
    const stage = stages[campaign.stage] ?? stages.draft;
    const share = campaign.total_recipients
        ? (campaign.delivered_count / campaign.total_recipients) * 100
        : 0;
    const bar = campaign.stage === 'sending' || (campaign.stage === 'done' && !short);

    return (
        <li className="border-b last:border-b-0">
            <Link
                href={show(campaign.id).url}
                className="flex min-h-14 items-center gap-2.5 px-0.5 py-2.5"
            >
                <span className="min-w-0 flex-1">
                    <span className="block truncate text-[15px] font-bold">
                        {campaign.name}
                    </span>
                    <span className="block text-[13px] text-muted-foreground tabular-nums">
                        {detail(campaign, short)}
                    </span>
                    {bar && (
                        <span className="mt-1.5 block h-1 overflow-hidden rounded bg-border">
                            <span
                                className={`block h-full ${campaign.stage === 'done' ? 'bg-success' : 'bg-primary'}`}
                                style={{ width: `${share}%` }}
                            />
                        </span>
                    )}
                </span>
                <Chip tone={stage.tone}>{stage.label}</Chip>
            </Link>
        </li>
    );
}
