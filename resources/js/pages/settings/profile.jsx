import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Field from '@/components/phone/field';
import PasswordField from '@/components/phone/password-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import SettingsLayout from '@/layouts/settings-layout';
import { notice } from '@/routes/verification';
import { Link, useForm, usePage } from '@inertiajs/react';

export default function Profile() {
    const { user } = usePage().props.auth;
    const form = useForm({
        business_name: user.business_name ?? '',
        name: user.name,
        phone: user.phone ?? '',
        email: user.email,
        current_password: '',
    });
    const field = (name) => ({
        name,
        value: form.data[name],
        onChange: (e) => form.setData(name, e.target.value),
        error: form.errors[name],
    });
    const newEmail = form.data.email.trim().toLowerCase() !== user.email.toLowerCase();

    return (
        <SettingsLayout title="Your details" page="profile">
            {!user.email_verified_at && (
                <Link href={notice()} className="flex min-h-11 items-center gap-2.5 rounded-xl bg-warning-bg px-3 py-2.5 text-[13px] font-semibold text-warning">
                    <span className="flex-1">Your email isn't confirmed yet</span>
                    <span className="font-bold">Confirm it</span>
                </Link>
            )}
            <form
                className="flex flex-col gap-3.5"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.patch(ProfileController.update().url, { preserveScroll: true, onSuccess: () => form.setDefaults({ ...form.data, current_password: '' }).setData('current_password', '') });
                }}
            >
                <Field label="Business name" autoComplete="organization" maxLength={100} hint="This is what customers will know you by." {...field('business_name')} />
                <Field label="Your name" required autoComplete="name" {...field('name')} />
                <Field label="Phone number" type="tel" inputMode="tel" autoComplete="tel" {...field('phone')} />
                <Field
                    label="Email"
                    type="email"
                    required
                    autoComplete="email"
                    hint={newEmail ? "We'll send a 6-digit code to this address to confirm it." : undefined}
                    {...field('email')}
                />
                {newEmail && (
                    <PasswordField
                        label="Your password"
                        required
                        autoComplete="current-password"
                        hint="To make sure it's you changing the email."
                        {...field('current_password')}
                    />
                )}
                <Button size="xl" className="mt-1" disabled={form.processing || !form.isDirty} data-test="update-profile-button">
                    {form.processing && <Spinner />}
                    {form.recentlySuccessful ? 'Saved' : 'Save changes'}
                </Button>
            </form>
        </SettingsLayout>
    );
}
