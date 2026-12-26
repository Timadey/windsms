import ActionRow from '@/components/phone/action-row';
import BottomSheet from '@/components/phone/bottom-sheet';
import Choice from '@/components/phone/choice';
import Field from '@/components/phone/field';
import { spaced } from '@/components/phone/person-row';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { router, useForm } from '@inertiajs/react';
import { Pencil, Trash2, UserMinus } from 'lucide-react';
import { useState } from 'react';
import subscribers from '../../routes/subscribers/index.ts';
import tags from '../../routes/tags/index.ts';

/** Add someone new, or change someone. */
export function PersonForm({ person, groups, groupId, onDone }) {
    const form = useForm({
        name: person?.name ?? '',
        phone_number: person ? spaced(person.phone) : '',
        tag_ids: person?.tag_ids ?? (groupId ? [groupId] : []),
    });
    const toggle = (id) =>
        form.setData('tag_ids', form.data.tag_ids.includes(id) ? form.data.tag_ids.filter((other) => other !== id) : [...form.data.tag_ids, id]);

    const submit = (e) => {
        e.preventDefault();
        form.submit(person ? subscribers.update(person.id) : subscribers.store(), { preserveScroll: true, onSuccess: onDone });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-3.5 pt-1">
            <Field label="Name (optional)" autoComplete="off" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
            <Field
                label="Phone number"
                type="tel"
                required
                autoComplete="off"
                placeholder="0803 456 7890"
                value={form.data.phone_number}
                onChange={(e) => form.setData('phone_number', e.target.value)}
                error={form.errors.phone_number}
            />
            {groups.length > 0 && (
                <fieldset className="flex flex-col gap-2">
                    <legend className="mb-1.5 text-[13px] font-semibold text-muted-foreground">Groups</legend>
                    {groups.map((group) => (
                        <Choice key={group.id} checked={form.data.tag_ids.includes(group.id)} onChange={() => toggle(group.id)} className="min-h-12">
                            <span className="min-w-0 flex-1 truncate text-[15px] font-bold">{group.name}</span>
                        </Choice>
                    ))}
                </fieldset>
            )}
            <Button size="xl" disabled={form.processing}>
                {form.processing && <Spinner />}
                Save contact
            </Button>
        </form>
    );
}

/** What can be done with one person. Render with a `key` per person. */
export default function PersonSheet({ person, groups, group, onClose }) {
    const [editing, setEditing] = useState(false);
    const name = person?.name || (person && spaced(person.phone));
    const act = (route) => router.visit(route, { preserveScroll: true, onSuccess: onClose });

    return (
        <BottomSheet open={Boolean(person)} onOpenChange={(open) => !open && onClose()} title={editing ? 'Edit contact' : name}>
            {person && editing && <PersonForm person={person} groups={groups} onDone={onClose} />}
            {person && !editing && (
                <>
                    <ActionRow icon={<Pencil />} title="Edit" hint="Name, number and groups" onClick={() => setEditing(true)} />
                    {group && (
                        <ActionRow
                            icon={<UserMinus />}
                            title={`Remove from ${group.name}`}
                            hint="They stay in your contacts"
                            onClick={() => act(tags.remove([group.id, person.id]))}
                        />
                    )}
                    <ActionRow
                        icon={<Trash2 />}
                        title="Delete contact"
                        hint="Removes them from every group"
                        onClick={() => confirm(`Delete ${name} from your contacts?`) && act(subscribers.destroy(person.id))}
                    />
                </>
            )}
        </BottomSheet>
    );
}
