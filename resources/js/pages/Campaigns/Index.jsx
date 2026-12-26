import Kito from '@/components/kito';
import CampaignRow from '@/components/phone/campaign-row';
import FilterChips from '@/components/phone/filter-chips';
import Pager from '@/components/phone/pager';
import SearchBox from '@/components/phone/search-box';
import { Button } from '@/components/ui/button';
import PhoneLayout from '@/layouts/phone-layout';
import { Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import routes from '../../routes/campaigns/index.ts';

const empty = {
    sending: 'Nothing is being sent right now.',
    scheduled: 'Nothing is waiting to go out.',
    done: 'No finished campaigns yet.',
};

export default function Campaigns({ campaigns, filter, search }) {
    const [searching, setSearching] = useState(search !== '');
    const url = (show, text = search) =>
        routes.index({ query: { show: show ?? undefined, search: text || undefined } }).url;

    return (
        <PhoneLayout
            title="Campaigns"
            tab="campaigns"
            className="gap-3 pt-3"
            action={
                <button
                    type="button"
                    aria-label="Search campaigns"
                    aria-expanded={searching}
                    onClick={() => setSearching(!searching)}
                    className="-mr-2.5 flex size-11 items-center justify-center rounded-xl hover:bg-muted"
                >
                    <Search className="size-[22px]" strokeWidth={1.8} />
                </button>
            }
        >
            {searching && <SearchBox label="Search campaigns" value={search} url={(text) => url(filter, text)} only={['campaigns', 'search']} autoFocus={search === ''} />}
            <FilterChips
                label="Filter campaigns"
                current={filter}
                items={[
                    { value: null, name: 'All', href: url(null) },
                    { value: 'sending', name: 'Sending', href: url('sending') },
                    { value: 'scheduled', name: 'Scheduled', href: url('scheduled') },
                    { value: 'done', name: 'Done', href: url('done') },
                ]}
            />
            {campaigns.data.length > 0 ? (
                <ul>
                    {campaigns.data.map((campaign) => (
                        <CampaignRow key={campaign.id} campaign={campaign} />
                    ))}
                </ul>
            ) : search || filter ? (
                <p className="py-8 text-center text-sm text-muted-foreground">
                    {search ? `No campaign is called “${search}”.` : empty[filter]}
                </p>
            ) : (
                <div className="flex flex-1 flex-col items-center justify-center gap-3 py-8 text-center">
                    <Kito pose="hello" className="w-28" />
                    <h2 className="text-xl font-extrabold">No campaigns yet</h2>
                    <p className="max-w-[280px] text-sm text-muted-foreground">
                        Your first message is one breeze away. Write it, pick your customers and send.
                    </p>
                    <Button asChild size="xl">
                        <Link href={routes.create().url}>New campaign</Link>
                    </Button>
                </div>
            )}
            <Pager page={campaigns} />
        </PhoneLayout>
    );
}
