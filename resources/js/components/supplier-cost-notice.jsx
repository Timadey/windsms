import { Link, usePage } from '@inertiajs/react';

/** Shown to admins on every page until they accept or dismiss the change. */
export default function SupplierCostNotice() {
    const { supplierCostAlerts } = usePage().props;

    if (!supplierCostAlerts) return null;

    return (
        <div
            role="status"
            className="border-b border-orange-200 bg-orange-50 px-6 py-3 text-sm text-orange-900"
        >
            An SMS supplier is charging a different cost from the one you
            entered.{' '}
            <Link href="/admin/pricing" className="font-medium underline">
                Review it
            </Link>
        </div>
    );
}
