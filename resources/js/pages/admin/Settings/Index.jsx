import React from 'react';
import { Head, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import InputError from '@/components/input-error';
import admin from '../../../routes/admin/index.ts';

const providerLabels = {
    smslive247: 'SMSLive247',
    kudisms: 'KudiSMS',
    mtn: 'MTN Nigeria',
};

const providerOptions = (names) =>
    names.map((value) => ({ value, label: providerLabels[value] ?? value }));

export default function SettingsIndex({ settings, providers, fakeSms }) {
    const { data, setData, post, processing, errors } = useForm({
        settings: [
            {
                key: 'sms_provider',
                value: settings.sms_provider,
                group: 'sms',
                label: 'Promotional route supplier',
                type: 'select',
                options: providerOptions(providers.promotional),
            },
            {
                key: 'sms_provider_corporate',
                value: settings.sms_provider_corporate,
                group: 'sms',
                label: 'Corporate route supplier (OTP, transactional, DND)',
                type: 'select',
                options: providerOptions(providers.corporate),
            },
            {
                key: 'shared_sender_id',
                value: settings.shared_sender_id,
                group: 'sms',
                label: 'Shared sender ID (promotional route)',
                hint: 'Used by customers without their own sender ID. Register it with the promotional supplier first. Leave blank and customers must have their own.',
                type: 'text',
            },
            {
                key: 'smslive247_api_key',
                value: '',
                group: 'sms',
                label: 'SMSLive247 API Key',
                type: 'password',
            },
            {
                key: 'kudisms_api_key',
                value: '',
                group: 'sms',
                label: 'KudiSMS API Key',
                type: 'password',
            },
            // Add more settings here as needed
        ]
    });

    const updateSetting = (index, value) => {
        const newSettings = [...data.settings];
        newSettings[index].value = value;
        setData('settings', newSettings);
    };

    const submit = (e) => {
        e.preventDefault();
        post(admin.settings.update(), {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={[
            { title: 'Admin', href: '#' },
            { title: 'Settings', href: admin.settings.index() },
        ]}>
            <Head title="System Settings" />

            <div className="py-4 sm:py-8">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <Card>
                        <CardHeader>
                            <CardTitle>SMS Configuration</CardTitle>
                            <CardDescription>
                                Configure SMS providers and API keys.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {fakeSms && (
                                <p className="mb-6 rounded-md border border-warning/25 bg-warning-bg p-3 text-sm text-warning">
                                    Test mode is on: all SMS go to a fake
                                    supplier and nothing reaches real phones. Set
                                    SMS_FAKE=false in the environment to use the
                                    suppliers below.
                                </p>
                            )}
                            <form onSubmit={submit} className="space-y-6">
                                {data.settings.map((setting, index) => (
                                    <div key={setting.key} className="space-y-2">
                                        <Label htmlFor={setting.key}>{setting.label}</Label>

                                        {setting.type === 'select' ? (
                                            <Select
                                                value={setting.value}
                                                onValueChange={(val) => updateSetting(index, val)}
                                            >
                                                <SelectTrigger className="w-full md:w-1/2">
                                                    <SelectValue placeholder="Select provider" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {setting.options.map((opt) => (
                                                        <SelectItem key={opt.value} value={opt.value}>
                                                            {opt.label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        ) : (
                                            <Input
                                                id={setting.key}
                                                type={setting.type || 'text'}
                                                value={setting.value}
                                                onChange={(e) => updateSetting(index, e.target.value)}
                                                className="w-full md:w-1/2"
                                                placeholder={setting.type === 'password' ? 'Leave blank to keep current value' : setting.label}
                                                autoComplete="off"
                                            />
                                        )}

                                        {setting.hint && <p className="text-sm text-muted-foreground md:w-1/2">{setting.hint}</p>}
                                        <InputError message={errors[`settings.${index}.value`]} />
                                    </div>
                                ))}

                                <div className="flex items-center gap-4">
                                    <Button disabled={processing}>
                                        Save Changes
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
