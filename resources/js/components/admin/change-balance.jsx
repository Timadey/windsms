import Field from '@/components/phone/field.jsx';
import PasswordField from '@/components/phone/password-field.jsx';
import Segmented from '@/components/phone/segmented.jsx';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { formatNaira, nairaToKobo } from '../../lib/money.js';

const uuid = () => {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
};

const empty = { direction: 'add', naira: '', reason: '', note: '', password: '', code: '' };

/** Add to or deduct from a customer's balance. */
export default function ChangeBalance({ customer, maxKobo }) {
    const [open, setOpen] = useState(false);
    // One key for each time the form is opened, so sending it twice changes the balance once.
    const [key, setKey] = useState('');
    const form = useForm(empty);
    const { data, setData, errors, processing } = form;
    const adding = data.direction === 'add';
    const kobo = nairaToKobo(data.naira);
    const after = customer.wallet_balance_kobo + (adding ? kobo : -kobo);

    const show = (value) => {
        if (processing) return;
        if (value) setKey(uuid());
        form.clearErrors();
        form.setData(empty);
        setOpen(value);
    };

    const submit = (event) => {
        event.preventDefault();
        form.transform(({ naira, ...rest }) => ({ ...rest, amount_kobo: nairaToKobo(naira), request_key: key }));
        form.post(`/admin/customers/${customer.id}/balance`, {
            preserveScroll: true,
            onSuccess: () => {
                form.setData(empty);
                setOpen(false);
            },
            onError: () => setData('code', ''), // Each code works once.
        });
    };

    return (
        <Dialog open={open} onOpenChange={show}>
            <DialogTrigger asChild>
                <Button variant="outline">Change balance</Button>
            </DialogTrigger>
            <DialogContent className="max-h-[94svh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Change balance</DialogTitle>
                    <DialogDescription className="wrap-anywhere">
                        {customer.name} has {formatNaira(customer.wallet_balance_kobo)}. They get an email, and see this in their wallet history.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <Segmented
                        label="Add or deduct"
                        value={data.direction}
                        onChange={(value) => setData('direction', value)}
                        options={[{ value: 'add', name: 'Add' }, { value: 'deduct', name: 'Deduct' }]}
                    />
                    <Field
                        label="Amount"
                        prefix="₦"
                        inputMode="decimal"
                        autoComplete="off"
                        required
                        value={data.naira}
                        onChange={(e) => setData('naira', (e.target.value.replace(/[^\d.]/g, '').match(/^\d{0,9}(\.\d{0,2})?/) ?? [''])[0])}
                        error={errors.amount_kobo}
                        hint={kobo > 0 && after >= 0 ? `New balance: ${formatNaira(after)}` : `Up to ${formatNaira(maxKobo)} in one change`}
                    />
                    <Field
                        label="Reason"
                        required
                        maxLength={120}
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                        error={errors.reason}
                        hint="The customer sees this."
                        placeholder={adding ? 'Bank transfer received' : 'Added by mistake'}
                    />
                    <Field
                        label="Private note (optional)"
                        maxLength={500}
                        value={data.note}
                        onChange={(e) => setData('note', e.target.value)}
                        error={errors.note}
                        hint="Only admins see this."
                    />
                    <PasswordField label="Your password" autoComplete="current-password" value={data.password} onChange={(e) => setData('password', e.target.value)} error={errors.password} />
                    <Field
                        label="Code from your authenticator app"
                        inputMode="numeric"
                        autoComplete="one-time-code"
                        required
                        value={data.code}
                        onChange={(e) => setData('code', e.target.value.replace(/\D/g, '').slice(0, 6))}
                        error={errors.code}
                    />
                    <Button size="xl" variant={adding ? 'default' : 'destructive'} disabled={processing || kobo <= 0}>
                        {adding ? 'Add' : 'Deduct'} {kobo > 0 && formatNaira(kobo)}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
