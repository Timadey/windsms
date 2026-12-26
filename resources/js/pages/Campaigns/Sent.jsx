import Kito from '@/components/kito';
import { number } from '@/components/phone/campaign-row';
import Chip from '@/components/phone/chip';
import { Button } from '@/components/ui/button';
import PhoneLayout from '@/layouts/phone-layout';
import { dashboard } from '@/routes';
import { Link } from '@inertiajs/react';
import { formatNaira } from '../../lib/money.js';
import { formatWhen } from '../../lib/when.js';
import { routeNames } from '../../lib/routes.js';
import campaigns from '../../routes/campaigns/index.ts';

export default function Sent({ campaign }) {
    const { scheduled, versions, total_recipients: total } = campaign;
    const customers = `${number(total)} ${total === 1 ? 'customer' : 'customers'}`;
    const when = formatWhen(campaign.dispatch_at).replace(/^T/, 't');

    return (
        <PhoneLayout title={scheduled ? 'Scheduled' : 'Sent'} heading={null} className="items-center pt-6 text-center">
            <div className="flex flex-1 flex-col items-center justify-center gap-3.5">
                <Kito pose={scheduled ? 'waiting' : 'sent'} className="w-[170px]" />
                <h1 className="text-[34px] leading-tight font-extrabold">
                    {scheduled ? 'All set to go' : "Sent! It's on the breeze"}
                </h1>
                <p className="max-w-[300px] text-[15px] text-muted-foreground">
                    {scheduled
                        ? `${customers} will hear from you ${when}. Keep enough in your wallet for it to go out.`
                        : `${customers} will hear from you in a moment. Watch each delivery land here.`}
                </p>
                <div className="flex flex-wrap justify-center gap-2">
                    {versions > 0 && <Chip tone="blue">{versions} {versions === 1 ? 'version' : 'versions'}</Chip>}
                    <Chip tone="blue">{routeNames[campaign.route]}</Chip>
                    {campaign.held_kobo > 0 && <Chip>{formatNaira(campaign.held_kobo)} at most</Chip>}
                </div>
            </div>
            <div className="flex w-full flex-col gap-2.5 pt-4">
                <Button asChild size="xl">
                    <Link href={campaigns.show(campaign.id).url}>{scheduled ? 'See campaign' : 'Watch delivery'}</Link>
                </Button>
                <Button asChild size="xl" variant="ghost" className="text-primary">
                    <Link href={dashboard()}>Back home</Link>
                </Button>
            </div>
        </PhoneLayout>
    );
}
