import Field from '@/components/phone/field';
import PasswordField from '@/components/phone/password-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { Form, Link } from '@inertiajs/react';

export default function Login({ status, canResetPassword, canRegister }) {
    return (
        <AuthLayout
            title="Log in"
            heading="Welcome back"
            lead="Log in to send, top up or check a campaign."
            link={canRegister && { href: register(), label: 'Create account' }}
        >
            {status && (
                <p role="status" className="mb-3.5 rounded-xl bg-success-bg px-3 py-2.5 text-sm font-semibold text-success">
                    {status}
                </p>
            )}
            <Form {...store.form()} resetOnError={['password']} disableWhileProcessing className="flex flex-col gap-3.5">
                {({ processing, errors }) => (
                    <>
                        <Field label="Email" name="email" type="email" required autoFocus autoComplete="email" error={errors.email} />
                        <PasswordField autoComplete="current-password" error={errors.password} />
                        <div className="flex items-center justify-between">
                            <label className="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-semibold">
                                <input type="checkbox" name="remember" className="size-5 accent-primary" />
                                Keep me logged in
                            </label>
                            {canResetPassword && (
                                <Link href={request()} prefetch className="flex min-h-11 items-center text-sm font-bold text-primary">
                                    Forgot password?
                                </Link>
                            )}
                        </div>
                        <Button type="submit" size="xl" data-test="login-button">
                            {processing && <Spinner />}
                            Log in
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
