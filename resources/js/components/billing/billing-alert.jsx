import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';
import Kito from '../kito.jsx';

export default function LowBalanceAlert({
    title,
    message,
    actionText = null,
    actionUrl = null,
}) {
    return (
        <div className="flex items-center gap-4 rounded-2xl border border-warning/25 bg-warning-bg p-4">
            <Kito pose="running-low" className="w-16 sm:w-20" />
            <div className="min-w-0 flex-1">
                <h2 className="text-lg font-bold">{title}</h2>
                <p className="mt-1 text-sm">{message}</p>
                {actionText && actionUrl && (
                    <Button asChild size="sm" className="mt-3">
                        <Link href={actionUrl}>{actionText}</Link>
                    </Button>
                )}
            </div>
        </div>
    );
}
