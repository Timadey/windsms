import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';
import { create as campaignCreate } from '../routes/campaigns/index.ts';
import Kito from './kito.jsx';

export default function NoCampaigns() {
    return (
        <div className="flex flex-col items-center px-4 py-8 text-center">
            <Kito pose="hello" className="w-28" />
            <h3 className="mt-3 text-lg font-bold">No campaigns yet</h3>
            <p className="mt-1 max-w-xs text-sm text-muted-foreground">
                Write one message and send it to everyone on your list.
            </p>
            <Button asChild className="mt-4">
                <Link href={campaignCreate().url}>Create your first campaign</Link>
            </Button>
        </div>
    );
}
