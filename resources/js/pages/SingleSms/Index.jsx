import StatusBadge from '@/components/status-badge';
import MessageCost from '../../components/billing/message-cost.jsx';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Pagination from '@/components/pagination.jsx';
import AppLayout from '@/layouts/app-layout.jsx';
import singleSms from '../../routes/single-sms/index.ts';
import { dashboard } from '../../routes/index.ts';

const breadcrumbs = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

export default function Index({ logs }) {
    const paginationLinks = logs?.links || [];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Single SMS Logs" />

            <div className="py-4 sm:py-8">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="overflow-hidden rounded-2xl border bg-card">
                        <div className="border-b p-4 sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 className="text-2xl font-semibold">
                                    Single SMS Logs
                                </h2>
                                <Link href={singleSms.create().url}>
                                    <Button>
                                        <Plus />
                                        Send New SMS
                                    </Button>
                                </Link>
                            </div>
                        </div>

                        <div className="p-4 sm:p-6">
                            <Table className="stack-on-phone">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Recipient</TableHead>
                                        <TableHead>Message</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Cost</TableHead>
                                        <TableHead>Sent At</TableHead>
                                        <TableHead>Type</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {logs.data.map((log) => (
                                        <TableRow key={log.id}>
                                            <TableCell className="font-medium">
                                                {log.subscriber ? (
                                                    <div>
                                                        <div className="font-bold">{log.subscriber.name}</div>
                                                        <div className="text-sm text-muted-foreground">{log.subscriber.phone_number}</div>
                                                    </div>
                                                ) : (
                                                    log.phone_number
                                                )}
                                            </TableCell>
                                            <TableCell className="md:max-w-xs md:truncate" title={log.message_sent}>
                                                {log.message_sent}
                                            </TableCell>
                                            <TableCell>
                                                <StatusBadge status={log.status} />
                                                {log.delivery_status && (
                                                    <div
                                                        className="mt-1 text-xs text-muted-foreground"
                                                        title={log.provider_status || ''}
                                                    >
                                                        {log.delivery_status}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <MessageCost log={log} />
                                            </TableCell>
                                            <TableCell>
                                                {log.sent_at
                                                    ? new Date(log.sent_at).toLocaleString()
                                                    : '-'}
                                            </TableCell>
                                            <TableCell>
                                                {log.campaign_id ? (
                                                    <Badge variant="outline">Campaign</Badge>
                                                ) : (
                                                    <Badge variant="outline">Single</Badge>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>

                            <Pagination links={paginationLinks} />

                            {logs.data.length === 0 && (
                                <div className="py-12 text-center text-muted-foreground">
                                    No SMS logs found.
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
