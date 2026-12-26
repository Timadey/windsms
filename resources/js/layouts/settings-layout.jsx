import FilterChips from '@/components/phone/filter-chips';
import PhoneLayout from '@/layouts/phone-layout';
import { dashboard } from '@/routes';
import { edit as theme } from '@/routes/appearance';
import { edit as profile } from '@/routes/profile';
import { show as twoStep } from '@/routes/two-factor';
import { edit as password } from '@/routes/user-password';

const pages = [
    { value: 'profile', name: 'Details', href: profile().url },
    { value: 'password', name: 'Password', href: password().url },
    { value: 'two-step', name: 'Two-step', href: twoStep().url },
    { value: 'theme', name: 'Theme', href: theme().url },
];

export default function SettingsLayout({ title, page, footer, children }) {
    return (
        <PhoneLayout title={title} heading="Settings" back={dashboard().url} className="gap-4" footer={footer}>
            <FilterChips label="Settings" items={pages} current={page} />
            {children}
        </PhoneLayout>
    );
}
