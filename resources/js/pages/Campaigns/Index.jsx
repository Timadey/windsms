import BrandIcon from '@/components/brand-icon';
import CampaignList from '@/components/campaign-list';
import NoCampaigns from '@/components/no-campaigns';
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/react';
import Pagination from '../../components/pagination.jsx';
import AppLayout from '../../layouts/app-layout.jsx';
import { create as campaignCreate } from '../../routes/campaigns/index.ts';
import { dashboard } from '../../routes/index.ts';

const breadcrumbs = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Campaigns', href: '/campaigns' },
];

export default function Index({ campaigns }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Campaigns" />

            <div className="mx-auto w-full max-w-5xl space-y-4 p-4 sm:space-y-6 sm:p-6">
                <div className="flex items-center justify-between gap-3">
                    <h1 className="text-2xl font-extrabold sm:text-3xl">
                        Campaigns
                    </h1>
                    {campaigns.data.length > 0 && (
                        <Button asChild>
                            <Link href={campaignCreate().url}>
                                <BrandIcon name="send" />
                                New campaign
                            </Link>
                        </Button>
                    )}
                </div>

                <div className="overflow-hidden rounded-2xl border bg-card">
                    {campaigns.data.length > 0 ? (
                        <CampaignList campaigns={campaigns.data} />
                    ) : (
                        <NoCampaigns />
                    )}
                </div>
                {campaigns.data.length > 0 && (
                    <Pagination links={campaigns.links} />
                )}
            </div>
        </AppLayout>
    );
}
