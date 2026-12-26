import PasswordController from '@/actions/App/Http/Controllers/Settings/PasswordController';
import PasswordField from '@/components/phone/password-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import SettingsLayout from '@/layouts/settings-layout';
import { Form } from '@inertiajs/react';

export default function Password() {
    return (
        <SettingsLayout title="Password" page="password">
            <Form
                {...PasswordController.update.form()}
                options={{ preserveScroll: true }}
                resetOnError
                resetOnSuccess
                disableWhileProcessing
                className="flex flex-col gap-3.5"
            >
                {({ errors, processing, recentlySuccessful }) => (
                    <>
                        <PasswordField label="Password now" name="current_password" autoComplete="current-password" error={errors.current_password} />
                        <PasswordField label="New password" autoComplete="new-password" minLength={8} hint="At least 8 characters." error={errors.password} />
                        <PasswordField label="New password again" name="password_confirmation" autoComplete="new-password" error={errors.password_confirmation} />
                        <Button type="submit" size="xl" className="mt-1" data-test="update-password-button">
                            {processing && <Spinner />}
                            Change password
                        </Button>
                        {recentlySuccessful && (
                            <p role="status" className="text-center text-sm font-semibold text-success">
                                Password changed. Use the new one next time.
                            </p>
                        )}
                    </>
                )}
            </Form>
        </SettingsLayout>
    );
}
