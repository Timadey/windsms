import { usePage } from '@inertiajs/react';

/** The address customers write to, from MAIL_REPLY_TO_ADDRESS. */
export default function SupportEmail() {
    const { supportEmail } = usePage().props;

    return <a href={`mailto:${supportEmail}`}>{supportEmail}</a>;
}
