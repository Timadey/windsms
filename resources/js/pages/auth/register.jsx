import Field from '@/components/phone/field';
import PasswordField from '@/components/phone/password-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { login, privacy, terms } from '@/routes';
import { store } from '@/routes/register';
import { Form, Link } from '@inertiajs/react';

export default function Register() {
    return (
        <AuthLayout
            title="Create your account"
            heading="Start sending in minutes"
            lead="Free to join. You only pay for the messages you send."
            link={{ href: login(), label: 'Log in' }}
        >
            <Form
                {...store.form()}
                disableWhileProcessing
                className="flex flex-col gap-3.5"
            >
                {({ processing, errors }) => (
                    <>
                        <Field label="Business name" name="business_name" required autoComplete="organization" maxLength={100} hint="This is what customers will know you by." error={errors.business_name} />
                        <Field label="Your name" name="name" required autoComplete="name" error={errors.name} />
                        <Field label="Phone number" name="phone" type="tel" inputMode="tel" required autoComplete="tel-national" prefix="+234" placeholder="803 456 7890" error={errors.phone} />
                        <Field label="Email" name="email" type="email" required autoComplete="email" error={errors.email} />
                        <PasswordField minLength={8} autoComplete="new-password" hint="At least 8 characters." error={errors.password} />
                        <Button type="submit" size="xl" className="mt-1 w-full" data-test="register-user-button">
                            {processing && <Spinner />}
                            Create my account
                        </Button>
                        <p className="text-center text-xs text-muted-foreground">
                            By creating an account you agree to our{' '}
                            <Link href={terms()} className="text-primary underline">terms</Link> and{' '}
                            <Link href={privacy()} className="text-primary underline">privacy policy</Link>.
                        </p>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
