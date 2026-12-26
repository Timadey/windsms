import FlashMessage from '@/components/flash-message';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';

export default function AppLayout({ children, breadcrumbs, ...props }) {
    return (
        <>
            <FlashMessage />
            <AppLayoutTemplate breadcrumbs={breadcrumbs} {...props}>
                {children}
            </AppLayoutTemplate>
        </>
    );
}
