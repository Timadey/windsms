import Pagination from '@/components/pagination';
import Chip from '@/components/phone/chip.jsx';
import FilterChips from '@/components/phone/filter-chips.jsx';
import SearchBox from '@/components/phone/search-box.jsx';
import { Card, CardContent } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { count } from '../../../components/admin/stats.jsx';
import { formatNaira } from '../../../lib/money.js';
import { formatWhen } from '../../../lib/when.js';

const address = (search, filter) => {
    const query = new URLSearchParams();
    if (search) query.set('search', search);
    if (filter !== 'all') query.set('filter', filter);

    return `/admin/customers${query.size ? `?${query}` : ''}`;
};

const filters = [
    ['all', 'All'],
    ['sending', 'Sent in 30 days'],
    ['never', 'Never sent'],
    ['frozen', 'Frozen'],
];

export default function Customers({ customers, search, filter }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Admin', href: '#' }, { title: 'Customers', href: '/admin/customers' }]}>
            <Head title="Customers" />
            <div className="mx-auto w-full max-w-4xl space-y-4 p-4 sm:p-6">
                <SearchBox label="Name, business, email or phone" value={search} url={(text) => address(text, filter)} only={['customers', 'search']} />
                <div className="-mx-4 overflow-hidden px-4 sm:mx-0 sm:px-0">
                    <FilterChips label="Show" current={filter} items={filters.map(([value, name]) => ({ value, name, href: address(search, value) }))} />
                </div>
                <p className="text-sm text-muted-foreground">
                    {count(customers.total)} {customers.total === 1 ? 'person' : 'people'}
                </p>
                <Card>
                    <CardContent>
                        {customers.data.length === 0 && <p className="text-sm text-muted-foreground">Nobody matches that.</p>}
                        <ul className="-my-4 divide-y">
                            {customers.data.map((customer) => (
                                <li key={customer.id}>
                                    <Link href={`/admin/customers/${customer.id}`} className="flex items-start justify-between gap-3 py-3.5 text-sm">
                                        <span className="min-w-0">
                                            <span className="flex flex-wrap items-center gap-2 font-bold">
                                                <span className="wrap-anywhere">{customer.name}</span>
                                                {customer.frozen && <Chip tone="red">Frozen</Chip>}
                                                {customer.is_admin && <Chip>Admin</Chip>}
                                            </span>
                                            <span className="block text-muted-foreground wrap-anywhere">
                                                {customer.business_name ? `${customer.business_name}, ` : ''}
                                                {customer.email}
                                            </span>
                                            <span className="block text-xs text-muted-foreground">
                                                {customer.last_sent_at ? `Last sent ${formatWhen(customer.last_sent_at)}` : `Joined ${formatWhen(customer.joined_at)}, never sent`}
                                            </span>
                                        </span>
                                        <span className="shrink-0 font-bold tabular-nums">{formatNaira(customer.wallet_balance_kobo)}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>
                {customers.last_page > 1 && <Pagination links={customers.links} />}
            </div>
        </AppLayout>
    );
}
