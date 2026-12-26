import Field from '@/components/phone/field';
import PasswordField from '@/components/phone/password-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { update } from '@/routes/password';
import { Form } from '@inertiajs/react';

export default function ResetPassword({ token, email }) {
    return (
        <AuthLayout title="Choose a new password" lead="You'll use it from now on to log in.">
            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnError={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-3.5"
            >
                {({ processing, errors }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="email" value={email} readOnly error={errors.email} />
                        <PasswordField label="New password" autoComplete="new-password" autoFocus minLength={8} hint="At least 8 characters." error={errors.password} />
                        <PasswordField label="New password again" name="password_confirmation" autoComplete="new-password" error={errors.password_confirmation} />
                        <Button type="submit" size="xl" data-test="reset-password-button">
                            {processing && <Spinner />}
                            Save new password
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
