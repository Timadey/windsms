import React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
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

const aiNames = { cohere: 'Cohere', openai: 'OpenAI', gemini: 'Google Gemini' };

const keyHints = {
    saved: 'A key is saved here.',
    environment: 'Using the key from the environment.',
    missing: 'No key yet.',
};

const removeKey = (key, name) => {
    if (confirm(`Remove the saved ${name} key? The one from the environment is used instead, if there is one.`)) {
        router.post(admin.settings.update(), { settings: [{ key, value: '', clear: true }] }, { preserveScroll: true });
    }
};

const smsFields = (providers) => [
    {
        key: 'sms_provider',
        label: 'Promotional route supplier',
        type: 'select',
        options: providerOptions(providers.promotional),
    },
    {
        key: 'sms_provider_corporate',
        label: 'Corporate route supplier (OTP, transactional, DND)',
        type: 'select',
        options: providerOptions(providers.corporate),
    },
    {
        key: 'shared_sender_id',
        label: 'Shared sender ID (promotional route)',
        hint: 'Used by customers without their own sender ID. Register it with the promotional supplier first. Leave blank and customers must have their own.',
        type: 'text',
    },
    {
        key: 'protected_names',
        label: 'Protected sender names',
        hint: 'Nobody can request a sender ID that looks like one of these. To let the real owner in, take their name out, and put it back once theirs is approved.',
        type: 'longtext',
    },
    {
        key: 'low_supplier_balance',
        label: 'Warn me when a supplier balance falls below',
        hint: 'In whatever the supplier shows, Naira or units. We check every 5 minutes and email you.',
        type: 'number',
    },
    { key: 'smslive247_api_key', label: 'SMSLive247 API Key', type: 'password' },
    { key: 'kudisms_api_key', label: 'KudiSMS API Key', type: 'password' },
];

const aiFields = (ai) => [
    {
        key: 'ai_provider',
        label: 'AI provider',
        type: 'select',
        options: [
            { value: 'env', label: `From the environment (${aiNames[ai.environmentProvider]})` },
            ...Object.keys(ai.providers).map((value) => ({ value, label: aiNames[value] })),
        ],
    },
    ...Object.entries(ai.providers).flatMap(([provider, { key, environmentModel }]) => [
        {
            key: `${provider}_api_key`,
            label: `${aiNames[provider]} API key`,
            type: 'password',
            hint: keyHints[key],
            placeholder: key === 'missing' ? 'Paste the key' : undefined,
            onRemove: key === 'saved' ? () => removeKey(`${provider}_api_key`, aiNames[provider]) : null,
        },
        {
            key: `${provider}_model`,
            label: `${aiNames[provider]} model`,
            type: 'text',
            placeholder: environmentModel,
            hint: `Leave blank to use ${environmentModel}.`,
        },
    ]),
];

function SettingsCard({ title, description, notice, fields, settings }) {
    const { data, setData, post, processing, errors } = useForm({
        settings: fields.map(({ key, type }) => ({ key, value: type === 'password' ? '' : String(settings[key] ?? '') })),
    });

    const update = (index, value) =>
        setData('settings', data.settings.map((setting, i) => (i === index ? { ...setting, value } : setting)));

    const submit = (e) => {
        e.preventDefault();
        post(admin.settings.update(), {
            preserveScroll: true,
            // A saved key should not stay in the field.
            onSuccess: () =>
                setData('settings', data.settings.map((setting, i) => (fields[i].type === 'password' ? { ...setting, value: '' } : setting))),
        });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                <CardDescription>{description}</CardDescription>
            </CardHeader>
            <CardContent>
                {notice}
                <form onSubmit={submit} className="space-y-6">
                    {fields.map((field, index) => (
                        <div key={field.key} className="space-y-2">
                            <Label htmlFor={field.key}>{field.label}</Label>

                            {field.type === 'select' ? (
                                <Select value={data.settings[index].value} onValueChange={(value) => update(index, value)}>
                                    <SelectTrigger id={field.key} className="w-full md:w-1/2">
                                        <SelectValue placeholder="Select provider" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {field.options.map((option) => (
                                            <SelectItem key={option.value} value={option.value}>
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            ) : field.type === 'longtext' ? (
                                <Textarea
                                    id={field.key}
                                    rows={6}
                                    value={data.settings[index].value}
                                    onChange={(e) => update(index, e.target.value)}
                                    className="w-full md:w-1/2"
                                />
                            ) : (
                                <Input
                                    id={field.key}
                                    type={field.type}
                                    value={data.settings[index].value}
                                    onChange={(e) => update(index, e.target.value)}
                                    className="w-full md:w-1/2"
                                    placeholder={field.placeholder ?? (field.type === 'password' ? 'Leave blank to keep current value' : field.label)}
                                    autoComplete={field.type === 'password' ? 'new-password' : 'off'}
                                />
                            )}

                            {field.hint && (
                                <p className="text-sm text-muted-foreground md:w-1/2">
                                    {field.hint}
                                    {field.onRemove && (
                                        <button type="button" onClick={field.onRemove} className="ml-2 font-semibold text-danger underline">
                                            Remove
                                        </button>
                                    )}
                                </p>
                            )}
                            <InputError message={errors[`settings.${index}.value`]} />
                        </div>
                    ))}

                    <Button disabled={processing}>Save Changes</Button>
                </form>
            </CardContent>
        </Card>
    );
}

export default function SettingsIndex({ settings, providers, fakeSms, ai }) {
    return (
        <AppLayout breadcrumbs={[
            { title: 'Admin', href: '#' },
            { title: 'Settings', href: admin.settings.index() },
        ]}>
            <Head title="System Settings" />

            <div className="py-4 sm:py-8">
                <div className="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
                    <SettingsCard
                        title="SMS Configuration"
                        description="Configure SMS providers and API keys."
                        settings={settings}
                        fields={smsFields(providers)}
                        notice={fakeSms && (
                            <p className="mb-6 rounded-md border border-warning/25 bg-warning-bg p-3 text-sm text-warning">
                                Test mode is on: all SMS go to a fake supplier and nothing reaches real phones. Set SMS_FAKE=false in
                                the environment to use the suppliers below.
                            </p>
                        )}
                    />
                    <SettingsCard
                        title="AI mixer"
                        description="Who writes the new versions of a message. Only the provider you choose needs a key. Changes apply straight away."
                        settings={settings}
                        fields={aiFields(ai)}
                    />
                </div>
            </div>
        </AppLayout>
    );
}
