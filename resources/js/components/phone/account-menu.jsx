import BrandIcon from '@/components/brand-icon';
import { logout } from '@/routes';
import { edit as profile } from '@/routes/profile';
import { router, usePage } from '@inertiajs/react';
import { BadgePercent, CodeXml, Gauge, LogOut, MessageSquare, Settings, ShieldAlert, ShieldCheck, SlidersHorizontal, Users } from 'lucide-react';
import { useState } from 'react';
import admin from '../../routes/admin/index.ts';
import developers from '../../routes/developers/index.ts';
import senderIds from '../../routes/sender-ids/index.ts';
import singleSms from '../../routes/single-sms/index.ts';
import ActionRow from './action-row.jsx';
import BottomSheet from './bottom-sheet.jsx';

export const initials = (name) =>
    (name ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('');

/** Everything that is not one of the five tabs. */
export default function AccountMenu({ name }) {
    const { auth } = usePage().props;
    const [open, setOpen] = useState(false);

    return (
        <BottomSheet
            open={open}
            onOpenChange={setOpen}
            title={name}
            trigger={
                <button
                    type="button"
                    aria-label="Account and settings"
                    className="flex size-11 shrink-0 items-center justify-center rounded-full bg-muted text-sm font-bold text-primary md:hidden"
                >
                    {initials(name)}
                </button>
            }
        >
            <ActionRow icon={<BrandIcon name="sender-id" className="size-[22px]" />} title="Sender IDs" hint="The names your customers see" href={senderIds.index().url} />
            <ActionRow icon={<MessageSquare />} title="Single SMS" hint="Send one message to one person" href={singleSms.index().url} />
            <ActionRow icon={<CodeXml />} title="Developers" hint="Send from your own app or website" href={developers.index().url} />
            <ActionRow icon={<Settings />} title="Settings" hint="Your details, password and theme" href={profile().url} />
            {auth.isAdmin && (
                <>
                    <ActionRow icon={<Gauge />} title="Overview" hint="Admin" href={admin.overview().url} />
                    <ActionRow icon={<Users />} title="Customers" hint="Admin" href={admin.customers.index().url} />
                    <ActionRow icon={<ShieldCheck />} title="Approve sender IDs" hint="Admin" href={admin.senderIds.index().url} />
                    <ActionRow icon={<ShieldAlert />} title="Payment disputes" hint="Admin" href={admin.disputes.index().url} />
                    <ActionRow icon={<BadgePercent />} title="SMS pricing" hint="Admin" href={admin.pricing.index().url} />
                    <ActionRow icon={<SlidersHorizontal />} title="Admin settings" hint="Admin" href={admin.settings.index().url} />
                </>
            )}
            <ActionRow
                icon={<LogOut />}
                title="Log out"
                onClick={() => router.post(logout().url, {}, { onSuccess: () => router.flushAll() })}
            />
        </BottomSheet>
    );
}
