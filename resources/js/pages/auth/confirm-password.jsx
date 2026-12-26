import PasswordField from '@/components/phone/password-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { dashboard } from '@/routes';
import { store } from '@/routes/password/confirm';
import { Form } from '@inertiajs/react';

export default function ConfirmPassword() {
    return (
        <AuthLayout
            title="Confirm your password"
            heading="Is it still you?"
            lead="Enter your password to change your security settings."
            pose="waiting"
            link={{ href: dashboard(), label: 'Cancel' }}
        >
            <Form {...store.form()} resetOnError={['password']} disableWhileProcessing className="flex flex-col gap-3.5">
                {({ processing, errors }) => (
                    <>
                        <PasswordField autoComplete="current-password" autoFocus error={errors.password} />
                        <Button type="submit" size="xl" data-test="confirm-password-button">
                            {processing && <Spinner />}
                            Continue
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
