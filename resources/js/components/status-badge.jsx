import { cn } from '@/lib/utils';

const styles = {
    draft: 'bg-muted text-muted-foreground',
    scheduled: 'bg-muted text-primary',
    processing: 'bg-muted text-primary',
    pending: 'bg-warning-bg text-warning',
    paused: 'bg-warning-bg text-warning',
    completed: 'bg-success-bg text-success',
    sent: 'bg-success-bg text-success',
    approved: 'bg-success-bg text-success',
    failed: 'bg-danger-bg text-danger',
    rejected: 'bg-danger-bg text-danger',
};

export default function StatusBadge({ status, className }) {
    return (
        <span
            className={cn(
                'inline-block rounded-md px-2 py-1 text-xs font-bold whitespace-nowrap capitalize',
                styles[status] ?? styles.draft,
                className,
            )}
        >
            {status}
        </span>
    );
}
