import Chip from '@/components/phone/chip';
import RecoveryCodes from '@/components/recovery-codes';
import TwoFactorSetup from '@/components/two-factor-setup';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import SettingsLayout from '@/layouts/settings-layout';
import { disable, enable } from '@/routes/two-factor';
import { router } from '@inertiajs/react';
import { useState } from 'react';

export default function TwoFactor({ requiresConfirmation = false, twoFactorEnabled: on = false }) {
    const twoFactor = useTwoFactorAuth();
    const [settingUp, setSettingUp] = useState(false);
    const [busy, setBusy] = useState(false);
    const waiting = { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) };

    const turnOn = () => (twoFactor.hasSetupData ? setSettingUp(true) : router.post(enable().url, {}, { ...waiting, onSuccess: () => setSettingUp(true) }));
    const turnOff = () => {
        if (!confirm('Turn off two-step sign-in? Your password alone will be enough to log in.')) return;
        router.delete(disable().url, { ...waiting, onSuccess: twoFactor.clearSetupData });
    };

    return (
        <SettingsLayout title="Two-step sign-in" page="two-step">
            <section className="flex flex-col gap-3 rounded-2xl border bg-card p-4">
                <div className="flex items-center justify-between gap-3">
                    <h2 className="text-lg font-extrabold">Two-step sign-in</h2>
                    <Chip tone={on ? 'green' : 'grey'}>{on ? 'On' : 'Off'}</Chip>
                </div>
                <p className="text-sm text-muted-foreground">
                    {on
                        ? 'After your password, we ask for a 6-digit code from your authenticator app.'
                        : 'Protect your wallet and contacts. After your password, we’ll ask for a 6-digit code from an app on your phone, so a stolen password isn’t enough.'}
                </p>
                <Button size="xl" variant={on ? 'outline' : 'default'} disabled={busy} onClick={on ? turnOff : turnOn}>
                    {busy && <Spinner />}
                    {on ? 'Turn off' : 'Turn on'}
                </Button>
            </section>

            {on && <RecoveryCodes codes={twoFactor.recoveryCodesList} fetchCodes={twoFactor.fetchRecoveryCodes} errors={twoFactor.errors} />}

            <TwoFactorSetup {...twoFactor} open={settingUp} onClose={() => setSettingUp(false)} requiresConfirmation={requiresConfirmation} />
        </SettingsLayout>
    );
}
