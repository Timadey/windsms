import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarSeparator,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { Link, usePage } from '@inertiajs/react';
import { index as campaignsIndex } from '@/routes/campaigns';
import { index as subscribersIndex } from '@/routes/subscribers';
import { index as SenderIdIndex } from '@/routes/sender-ids';
import { index as singleSmsIndex } from '@/routes/single-sms';
import {
    CodeXml,
    LayoutGrid,
    Megaphone,
    Coins,
    ArrowDownUp,
    Gauge,
    Settings,
    ShieldAlert, ShieldCheck,
    Users,
} from 'lucide-react';
import AppLogo from './app-logo';
import BrandIcon from './brand-icon';
import billing from '../routes/billing/index.ts';
import admin from '../routes/admin/index.ts';
// import { admin } from '../routes/admin/index.ts';

const brandIcon = (name) => {
    const Icon = () => <BrandIcon name={name} className="size-4" />;
    Icon.displayName = `BrandIcon(${name})`;

    return Icon;
};

const mainNavItems = [
    {
        title: 'Home',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Compose SMS',
        href: singleSmsIndex(),
        icon: brandIcon('send'),
    },
    {
        title: 'Campaigns',
        href: campaignsIndex(),
        icon: Megaphone,
    },
    {
        title: 'Contacts',
        href: subscribersIndex(),
        icon: brandIcon('contacts'),
    },
    {
        title: 'Sender ID',
        href: SenderIdIndex(),
        icon: brandIcon('sender-id'),
    },
    {
        title: 'Wallet',
        href: billing.index().url,
        icon: brandIcon('wallet'),
    },
    {
        title: 'Developers',
        href: '/developers',
        icon: CodeXml,
    },
];

const adminNavItems = [
    {
        title: 'Overview',
        href: '/admin/overview',
        icon: Gauge,
    },
    {
        title: 'Customers',
        href: '/admin/customers',
        icon: Users,
    },
    {
        title: 'Balance Changes',
        href: '/admin/balance-changes',
        icon: ArrowDownUp,
    },
    {
        title: 'Admin Settings',
        href: admin.settings.index().url,
        icon: Settings,
    },
    {
        title: 'SMS Pricing',
        href: '/admin/pricing',
        icon: Coins,
    },
    {
        title: 'Sender ID Approvals',
        href: admin.senderIds.index().url,
        icon: ShieldCheck,
    },
    {
        title: 'Payment Disputes',
        href: '/admin/disputes',
        icon: ShieldAlert,
    },
];

const footerNavItems = [
    // {
    //     title: 'Repository',
    //     href: 'https://github.com/laravel/react-starter-kit',
    //     icon: Folder,
    // },
    // {
    //     title: 'Documentation',
    //     href: 'https://laravel.com/docs/starter-kits#react',
    //     icon: BookOpen,
    // },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const isAdmin = auth?.isAdmin;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                {isAdmin && (
                    <>
                        <SidebarSeparator className="mx-0" />
                        <NavMain items={adminNavItems} label="Admin" />
                    </>
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
