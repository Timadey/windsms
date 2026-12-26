import { usePage } from '@inertiajs/react';

/** On every page while a disputed payment keeps the wallet on hold. */
export default function FrozenNotice() {
    const { auth, supportEmail } = usePage().props;

    if (!auth.user?.wallet_frozen_at) return null;

    return (
        <div role="status" className="border-b border-danger/25 bg-danger-bg px-5 py-3 text-sm text-danger">
            <strong>Your wallet is on hold</strong> because a card payment was disputed with the bank. You can't send
            messages or top up for now, and your campaigns are paused. To sort it out, write to{' '}
            <a href={`mailto:${supportEmail}`} className="font-medium wrap-anywhere underline">
                {supportEmail}
            </a>
            .
        </div>
    );
}
