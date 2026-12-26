import Field from '@/components/phone/field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import tags from '../../routes/tags/index.ts';

const colours = { '#1B66C9': 'Blue', '#FFB020': 'Yellow', '#7CC4FF': 'Sky', '#18794E': 'Green', '#B4372A': 'Red', '#4A5D78': 'Grey' };

export default function GroupForm({ group, onDone }) {
    const form = useForm({ name: group?.name ?? '', color: group?.color ?? '#1B66C9' });

    const submit = (e) => {
        e.preventDefault();
        form.submit(group ? tags.update(group.id) : tags.store(), { onSuccess: onDone });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-3.5 pt-1">
            <Field
                label="Group name"
                required
                maxLength={50}
                autoComplete="off"
                placeholder="Regular customers"
                value={form.data.name}
                onChange={(e) => form.setData('name', e.target.value)}
                error={form.errors.name}
            />
            <fieldset>
                <legend className="mb-1 text-[13px] font-semibold text-muted-foreground">Colour</legend>
                <div className="-ml-1.5 flex">
                    {Object.entries(colours).map(([value, name]) => (
                        <label key={value} className="flex size-11 cursor-pointer items-center justify-center">
                            <input
                                type="radio"
                                name="color"
                                className="peer sr-only"
                                checked={form.data.color.toUpperCase() === value}
                                onChange={() => form.setData('color', value)}
                            />
                            <span className="sr-only">{name}</span>
                            <span
                                aria-hidden="true"
                                className={cn('size-7 rounded-full ring-offset-3 ring-offset-background peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:ring-3 peer-focus-visible:ring-ring')}
                                style={{ background: value }}
                            />
                        </label>
                    ))}
                </div>
            </fieldset>
            <Button size="xl" disabled={form.processing}>
                {form.processing && <Spinner />}
                {group ? 'Save group' : 'Create group'}
            </Button>
            {group && (
                <Button
                    type="button"
                    size="xl"
                    variant="ghost"
                    className="text-danger"
                    onClick={() =>
                        confirm(`Delete the group “${group.name}”? The people in it stay in your contacts.`) &&
                        router.delete(tags.destroy(group.id).url, { onSuccess: onDone })
                    }
                >
                    Delete group
                </Button>
            )}
        </form>
    );
}
