import CodeInput from '@/components/phone/code-input';
import Field from '@/components/phone/field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';
import { store } from '@/routes/two-factor/login';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function TwoFactorChallenge() {
    const [recovering, setRecovering] = useState(false);
    const form = useForm({ code: '', recovery_code: '' });
    const ready = recovering ? form.data.recovery_code.trim() : form.data.code.length === 6;

    const submit = (e) => {
        e.preventDefault();
        form.transform((data) => (recovering ? { recovery_code: data.recovery_code.trim() } : { code: data.code }));
        form.post(store().url, { onError: () => form.reset() });
    };
    const swap = () => {
        form.reset();
        form.clearErrors();
        setRecovering(!recovering);
    };

    return (
        <AuthLayout
            title="Two-step sign-in"
            heading={recovering ? 'Use a recovery code' : 'Enter your code'}
            lead={
                recovering
                    ? 'One of the codes you saved when you turned on two-step sign-in. Each works once.'
                    : 'Open your authenticator app and type the 6 digits it shows for windsms.'
            }
            pose="waiting"
            link={{ href: login(), label: 'Start again' }}
        >
            <form onSubmit={submit} className="flex flex-col gap-3.5">
                {recovering ? (
                    <Field
                        label="Recovery code"
                        autoFocus
                        autoComplete="off"
                        autoCapitalize="off"
                        value={form.data.recovery_code}
                        onChange={(e) => form.setData('recovery_code', e.target.value)}
                        error={form.errors.recovery_code}
                    />
                ) : (
                    <CodeInput value={form.data.code} onChange={(code) => form.setData('code', code)} error={form.errors.code} />
                )}
                <Button type="submit" size="xl" disabled={!ready || form.processing} className="mt-1.5">
                    {form.processing && <Spinner />}
                    Log in
                </Button>
                <button type="button" onClick={swap} className="min-h-11 text-sm font-bold text-primary">
                    {recovering ? 'Use my authenticator app' : "Can't use your app? Use a recovery code"}
                </button>
            </form>
        </AuthLayout>
    );
}
