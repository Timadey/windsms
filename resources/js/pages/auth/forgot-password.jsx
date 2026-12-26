import Field from '@/components/phone/field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';
import { email } from '@/routes/password';
import { Form } from '@inertiajs/react';

export default function ForgotPassword({ status }) {
    return (
        <AuthLayout
            title="Forgot password"
            heading="Forgot your password?"
            lead="Tell us your email and we'll send you a link to choose a new one."
            pose="waiting"
            link={{ href: login(), label: 'Log in' }}
        >
            {status && (
                <p role="status" className="mb-3.5 rounded-xl bg-success-bg px-3 py-2.5 text-sm font-semibold text-success">
                    {status}
                </p>
            )}
            <Form {...email.form()} disableWhileProcessing className="flex flex-col gap-3.5">
                {({ processing, errors }) => (
                    <>
                        <Field label="Email" name="email" type="email" required autoFocus autoComplete="email" error={errors.email} />
                        <Button type="submit" size="xl" data-test="email-password-reset-link-button">
                            {processing && <Spinner />}
                            Email me a link
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
