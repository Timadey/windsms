import Kito from '@/components/kito';
import Field from '@/components/phone/field';
import { Button } from '@/components/ui/button';
import { InputOTP, InputOTPSlot } from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';
import { address, code as codeRoute, send } from '@/routes/verification';
import { Head, router, useForm } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { ChevronLeft, Mail } from 'lucide-react';
import { useEffect, useState } from 'react';

const webmail = {
    'gmail.com': 'https://mail.google.com/',
    'googlemail.com': 'https://mail.google.com/',
    'yahoo.com': 'https://mail.yahoo.com/',
    'ymail.com': 'https://mail.yahoo.com/',
    'outlook.com': 'https://outlook.live.com/mail/',
    'hotmail.com': 'https://outlook.live.com/mail/',
    'live.com': 'https://outlook.live.com/mail/',
};

/** There is no universal link to an inbox, so use what each device has. */
function inboxLink(email) {
    if (/android/i.test(navigator.userAgent)) {
        return 'intent:#Intent;action=android.intent.action.MAIN;category=android.intent.category.APP_EMAIL;launchFlags=0x10000000;end';
    }
    if (/iphone|ipad/i.test(navigator.userAgent)) return 'message://';

    return webmail[email.split('@')[1]?.toLowerCase()];
}

function Resend({ resendIn }) {
    const [seconds, setSeconds] = useState(resendIn);

    useEffect(() => {
        const timer = setInterval(() => setSeconds((s) => Math.max(0, s - 1)), 1000);
        return () => clearInterval(timer);
    }, []);

    return (
        <p className="flex min-h-11 items-center gap-1 text-[13px] text-muted-foreground">
            Didn't get it?
            <button
                type="button"
                disabled={seconds > 0}
                onClick={() => router.post(send().url, {}, { preserveScroll: true })}
                className="min-h-11 font-bold text-primary underline disabled:text-muted-foreground disabled:no-underline"
            >
                Resend
            </button>
            {seconds > 0 && (
                <span className="tabular-nums">
                    in {Math.floor(seconds / 60)}:{String(seconds % 60).padStart(2, '0')}
                </span>
            )}
        </p>
    );
}

function ChangeAddress({ email, onDone }) {
    const form = useForm({ email });

    return (
        <form
            className="flex w-full flex-col gap-3 text-left"
            onSubmit={(e) => {
                e.preventDefault();
                form.put(address().url, { onSuccess: onDone });
            }}
        >
            <Field label="Email" type="email" required autoFocus autoComplete="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value.toLowerCase())} error={form.errors.email} />
            <Button size="xl" disabled={form.processing}>
                {form.processing && <Spinner />}
                Send a code here
            </Button>
        </form>
    );
}

export default function VerifyEmail({ email, resendIn }) {
    const [changing, setChanging] = useState(false);
    const form = useForm({ code: '' });
    const inbox = inboxLink(email);

    const submit = () =>
        form.post(codeRoute().url, { onError: () => form.setData('code', '') });

    return (
        <div className="mx-auto flex min-h-svh w-full max-w-lg flex-col bg-background leading-[1.45]">
            <Head title="Check your email" />
            <header className="flex min-h-[60px] items-center p-1">
                <button
                    type="button"
                    aria-label={changing ? 'Back' : 'Log out and go back'}
                    onClick={() => (changing ? setChanging(false) : router.post(logout().url))}
                    className="flex size-11 items-center justify-center rounded-xl hover:bg-muted"
                >
                    <ChevronLeft className="size-[22px]" strokeWidth={2.2} />
                </button>
            </header>

            <main className="flex flex-1 flex-col items-center gap-3.5 px-5 pt-6 text-center">
                <Kito pose="waiting" className="w-[150px]" />
                <h1 className="text-[28px] font-extrabold">
                    {changing ? 'Change your email' : 'Check your email'}
                </h1>
                {changing ? (
                    <ChangeAddress email={email} onDone={() => setChanging(false)} />
                ) : (
                    <>
                        <p className="max-w-[300px] text-[15px] text-muted-foreground">
                            We sent a 6-digit code to{' '}
                            <strong className="wrap-break-word text-foreground">{email}</strong>. Enter it below to
                            confirm it's you.
                        </p>
                        <InputOTP
                            aria-label="6-digit code"
                            maxLength={6}
                            pattern={REGEXP_ONLY_DIGITS}
                            autoComplete="one-time-code"
                            autoFocus
                            value={form.data.code}
                            onChange={(value) => form.setData('code', value)}
                            containerClassName="mt-1.5 gap-2"
                        >
                            {[0, 1, 2, 3, 4, 5].map((index) => (
                                <InputOTPSlot
                                    key={index}
                                    index={index}
                                    className={cn(
                                        'h-[54px] w-11 rounded-[10px] border-[1.5px] bg-card text-[22px] font-bold shadow-none first:rounded-l-[10px] first:border-l-[1.5px] last:rounded-r-[10px]',
                                        form.errors.code && 'border-destructive',
                                    )}
                                />
                            ))}
                        </InputOTP>
                        {form.errors.code && (
                            <p role="alert" className="text-[13px] font-semibold text-danger">
                                {form.errors.code}
                            </p>
                        )}
                        <Resend key={`${email}-${resendIn}`} resendIn={resendIn} />
                    </>
                )}
            </main>

            {!changing && (
                <footer className="flex flex-col gap-2.5 px-5 pt-4 pb-7">
                    <Button size="xl" onClick={submit} disabled={form.processing || form.data.code.length < 6}>
                        {form.processing && <Spinner />}
                        Confirm and continue
                    </Button>
                    {inbox && (
                        <Button asChild size="xl" variant="outline">
                            <a href={inbox}>
                                <Mail />
                                Open my email app
                            </a>
                        </Button>
                    )}
                    <button
                        type="button"
                        onClick={() => setChanging(true)}
                        className="min-h-11 text-[13px] text-primary underline"
                    >
                        Wrong email? Change it
                    </button>
                </footer>
            )}
        </div>
    );
}
