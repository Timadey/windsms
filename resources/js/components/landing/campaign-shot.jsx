import Kito from '@/components/kito';
import { number } from '@/components/phone/campaign-row';
import Chip from '@/components/phone/chip';
import { ChevronLeft, RefreshCw } from 'lucide-react';
import { formatNaira } from '../../lib/money.js';
import { routeNames } from '../../lib/routes.js';

const delivered = 744;
const awaiting = 470;
const failed = 38;
const refunded = 12;
const total = delivered + awaiting + failed;
const share = (count) => ({ width: `${(count / total) * 100}%` });

const tiles = [
    ['Delivered', delivered, 'bg-success-bg text-success'],
    ['Awaiting', awaiting, 'bg-muted text-[#0f4c99] dark:text-secondary-foreground'],
    ['Failed', failed, 'bg-danger-bg text-danger'],
];

/** The campaign screen (pages/Campaigns/Show.jsx) with example numbers. Keep the two looking alike. */
export default function CampaignShot({ pageKobo }) {
    const details = [
        ['From', 'BisiBakes'],
        ['Kind', routeNames.promotional],
        ['Started', 'Today, 9:02 AM'],
        ['Charged', formatNaira(total * pageKobo)],
    ];

    return (
        <div
            role="img"
            aria-label={`The windsms campaign screen: ${number(delivered)} of ${number(total)} messages delivered so far, updating live`}
            className="mx-auto max-h-[520px] w-[300px] max-w-full overflow-hidden rounded-[28px] bg-card text-foreground [mask-image:linear-gradient(#000_78%,transparent)] md:mx-0"
        >
            <div className="flex min-h-[60px] items-center gap-1 py-2 pr-[18px] pl-1">
                <span className="flex size-11 shrink-0 items-center justify-center">
                    <ChevronLeft className="size-[22px]" strokeWidth={2.2} />
                </span>
                <p className="min-w-0 flex-1 truncate font-display text-xl font-extrabold tracking-tight">New menu alert</p>
                <Chip tone="blue">Sending</Chip>
            </div>
            <div className="flex flex-col gap-3.5 px-[18px] pb-[22px]">
                <div className="flex items-center gap-3">
                    <Kito pose="sending" className="w-16" />
                    <div>
                        <p className="font-display text-[30px] leading-tight font-extrabold tracking-tight tabular-nums">
                            {number(delivered)} <span className="text-lg text-muted-foreground">of {number(total)} delivered</span>
                        </p>
                        <p className="flex items-center gap-1.5 text-[13px] text-muted-foreground">
                            <span className="size-2 animate-pulse rounded-full bg-success" />
                            Updating live
                        </p>
                    </div>
                </div>
                <div className="h-3.5 overflow-hidden rounded-lg bg-border">
                    <div className="hp-fill flex h-full gap-0.5">
                        <span className="bg-success" style={share(delivered)} />
                        <span className="bg-sky" style={share(awaiting)} />
                        <span className="bg-danger" style={share(failed)} />
                    </div>
                </div>
                <div className="flex gap-2">
                    {tiles.map(([label, count, colours]) => (
                        <div key={label} className={`flex-1 rounded-[14px] p-3 ${colours}`}>
                            <p className="font-display text-2xl leading-tight font-extrabold tabular-nums">{number(count)}</p>
                            <p className="text-xs font-bold">{label}</p>
                        </div>
                    ))}
                </div>
                <p className="flex items-center gap-2.5 rounded-[14px] border px-3 py-2.5 text-[13px] tabular-nums">
                    <RefreshCw className="size-[22px] shrink-0 text-primary" strokeWidth={1.8} />
                    <span>
                        <strong>{formatNaira(refunded * pageKobo)} refunded</strong> for {refunded} confirmed failures.{' '}
                        {failed - refunded} others are still being checked with the network.
                    </span>
                </p>
                <div className="grid grid-cols-2 gap-3 rounded-2xl border p-4 text-[13px] tabular-nums">
                    {details.map(([label, value]) => (
                        <div key={label}>
                            <p className="text-muted-foreground">{label}</p>
                            <p className="font-bold">{value}</p>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}
