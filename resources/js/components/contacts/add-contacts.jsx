import ActionRow from '@/components/phone/action-row';
import BottomSheet from '@/components/phone/bottom-sheet';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useForm } from '@inertiajs/react';
import { ClipboardList, Smartphone, Upload, User } from 'lucide-react';
import { useRef, useState } from 'react';
import subscribers from '../../routes/subscribers/index.ts';
import { PersonForm } from './person-sheet.jsx';

// Only Chrome on Android lets a website open the phone book, and only over HTTPS.
const canPick = () => typeof navigator !== 'undefined' && 'contacts' in navigator && 'select' in navigator.contacts;

const titles = { paste: 'Paste numbers', person: 'Add one person' };

/** The four ways to add people. Lists go to the check screen before saving. */
export default function AddContacts({ groups, groupId = null, trigger }) {
    const [open, setOpen] = useState(false);
    const [way, setWay] = useState(null);
    const [problem, setProblem] = useState(null);
    const file = useRef(null);
    const form = useForm({ numbers: '' });
    const error = problem ?? form.errors.file ?? form.errors.numbers ?? form.errors.contacts;

    const toggle = (next) => {
        setOpen(next);
        if (next) {
            setWay(null);
            setProblem(null);
            form.clearErrors();
        }
    };
    const send = (data) => {
        setProblem(null);
        form.transform(() => ({ ...data, tag_id: groupId }));
        form.post(subscribers.import.store().url, { forceFormData: data.source === 'file' });
    };
    const pick = async () => {
        try {
            const chosen = await navigator.contacts.select(['name', 'tel'], { multiple: true });
            if (chosen.length > 0) {
                send({ source: 'phone', contacts: chosen.map(({ name, tel }) => ({ name: name?.[0] ?? '', tel: tel ?? [] })) });
            }
        } catch {
            setProblem('Your phone did not let us open the phone book. Try pasting the numbers instead.');
        }
    };

    return (
        <BottomSheet open={open} onOpenChange={toggle} title={titles[way] ?? 'Add contacts'} trigger={trigger}>
            {way === null && (
                <>
                    {canPick() && (
                        <ActionRow icon={<Smartphone />} title="Pick from my phone" hint="Choose people from your phone book" onClick={pick} disabled={form.processing} />
                    )}
                    <ActionRow icon={<ClipboardList />} title="Paste numbers" hint="From WhatsApp, Excel or anywhere, one per line" onClick={() => setWay('paste')} />
                    <ActionRow
                        icon={form.processing ? <Spinner /> : <Upload />}
                        title="Upload a file"
                        hint="CSV or Excel, with names if you have them"
                        disabled={form.processing}
                        onClick={() => file.current.click()}
                    />
                    <ActionRow icon={<User />} title="Add one person" hint="Type a name and number" onClick={() => setWay('person')} />
                    <input
                        ref={file}
                        type="file"
                        hidden
                        accept=".csv,.txt,.xlsx"
                        onChange={(e) => {
                            const chosen = e.target.files[0];
                            e.target.value = '';
                            if (chosen) send({ source: 'file', file: chosen });
                        }}
                    />
                    {error && <p role="alert" className="mt-2 rounded-xl bg-danger-bg px-3 py-2.5 text-[13px] font-semibold text-danger">{error}</p>}
                    {!canPick() && (
                        <p className="mt-2 text-xs text-muted-foreground">
                            On an Android phone with Chrome you can also pick people straight from your phone book.
                        </p>
                    )}
                </>
            )}
            {way === 'paste' && (
                <form
                    className="flex flex-col gap-3 pt-1"
                    onSubmit={(e) => {
                        e.preventDefault();
                        send({ source: 'paste', numbers: form.data.numbers });
                    }}
                >
                    <label htmlFor="paste" className="text-[13px] font-semibold text-muted-foreground">
                        One person on each line. Names are picked up too.
                    </label>
                    <textarea
                        id="paste"
                        rows={8}
                        autoFocus
                        value={form.data.numbers}
                        onChange={(e) => form.setData('numbers', e.target.value)}
                        placeholder={'Ada Okafor 0803 456 7890\n0812 345 6789'}
                        className="w-full rounded-xl border-[1.5px] border-input bg-card p-3 text-base outline-none placeholder:text-muted-foreground focus:border-primary"
                    />
                    {error && <p role="alert" className="text-xs font-semibold text-danger">{error}</p>}
                    <Button size="xl" disabled={form.processing || !form.data.numbers.trim()}>
                        {form.processing && <Spinner />}
                        Check numbers
                    </Button>
                </form>
            )}
            {way === 'person' && <PersonForm groups={groups} groupId={groupId} onDone={() => setOpen(false)} />}
        </BottomSheet>
    );
}
