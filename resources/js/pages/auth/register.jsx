import Kito from '@/components/kito';
import Breeze from '@/components/phone/breeze';
import Field from '@/components/phone/field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { home, login, privacy, terms } from '@/routes';
import { store } from '@/routes/register';
import { Form, Head, Link } from '@inertiajs/react';
import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';

export default function Register() {
    const [showPassword, setShowPassword] = useState(false);
    const EyeIcon = showPassword ? EyeOff : Eye;

    return (
        <div className="min-h-svh bg-background leading-[1.45] md:flex md:items-center md:justify-center md:p-10">
            <Head title="Create your account" />
            <div className="mx-auto w-full max-w-lg overflow-hidden md:rounded-3xl md:border">
                <header className="relative overflow-hidden bg-breeze px-5 pt-5 pb-10 text-white">
                    <Breeze />
                    <div className="relative flex items-center justify-between">
                        <Link href={home()} className="flex min-h-11 items-center">
                            <img src="/brand/logo/windsms-wordmark-white.svg" alt="windsms" className="h-6 w-auto" />
                        </Link>
                        <Link href={login()} className="flex min-h-11 items-center text-sm font-bold underline">
                            Log in
                        </Link>
                    </div>
                    <div className="relative mt-3.5 flex items-end gap-2">
                        <div className="flex-1">
                            <h1 className="text-[32px] leading-[1.05] font-extrabold">Start sending in minutes</h1>
                            <p className="mt-1.5 text-sm text-mist">
                                Free to join. You only pay for the messages you send.
                            </p>
                        </div>
                        <Kito pose="hello" onBlue className="w-24" />
                    </div>
                </header>

                <Form
                    {...store.form()}
                    disableWhileProcessing
                    className="relative -mt-5 flex flex-col gap-3.5 rounded-t-[20px] bg-background p-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field label="Business name" name="business_name" required autoComplete="organization" maxLength={100} hint="This is what customers will know you by." error={errors.business_name} />
                            <Field label="Your name" name="name" required autoComplete="name" error={errors.name} />
                            <Field label="Phone number" name="phone" type="tel" inputMode="tel" required autoComplete="tel-national" prefix="+234" placeholder="803 456 7890" error={errors.phone} />
                            <Field label="Email" name="email" type="email" required autoComplete="email" error={errors.email} />
                            <Field
                                label="Password"
                                name="password"
                                type={showPassword ? 'text' : 'password'}
                                required
                                minLength={8}
                                autoComplete="new-password"
                                hint="At least 8 characters."
                                error={errors.password}
                                suffix={
                                    <button
                                        type="button"
                                        aria-label={showPassword ? 'Hide password' : 'Show password'}
                                        onClick={() => setShowPassword(!showPassword)}
                                        className="flex size-11 items-center justify-center text-muted-foreground"
                                    >
                                        <EyeIcon className="size-5" />
                                    </button>
                                }
                            />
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
            </div>
        </div>
    );
}
