import { number } from '@/components/phone/campaign-row';
import Field, { fieldBox } from '@/components/phone/field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { cn } from '@/lib/utils';
import { useForm } from '@inertiajs/react';
import { CheckCheck, ChevronDown, CircleAlert, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import subscribers from '../../routes/subscribers/index.ts';

const sources = { paste: 'what you pasted', file: 'your file', phone: 'your phone book' };
const reasons = {
    too_short: ['Too short'],
    too_long: ['Too long'],
    foreign: ['Not a Nigerian number', 'Only Nigerian numbers can receive messages for now.'],
    not_mobile: ['Not a mobile number'],
};
const ordinals = ['first', 'second', 'third', 'fourth', 'fifth'];
const SHOWN = 2;

function Line({ icon: Icon, tone, children }) {
    return (
        <li className={cn('flex items-center gap-3 rounded-[14px] px-3.5 py-3 font-bold tabular-nums', tone)}>
            <Icon className="size-[22px] shrink-0" strokeWidth={1.8} />
            {children}
        </li>
    );
}

export default function Import({ source, ready, existing, repeats, problems, problemCount, groups, groupId }) {
    const [showAll, setShowAll] = useState(false);
    const form = useForm({
        fixes: problems.map(({ raw }) => raw),
        group: groupId ? String(groupId) : '',
        new_group: '',
    });
    const isNew = form.data.group === 'new';
    const chosen = groups.find(({ id }) => String(id) === form.data.group);
    // An untouched or emptied number is left out.
    const fixed = form.data.fixes.filter((value, i) => value.trim() && value !== problems[i].raw).length;
    const saving = ready + fixed;
    const canSave = saving > 0 || (existing > 0 && form.data.group !== '');
    const hidden = problems.length - SHOWN;
    // An error on a hidden number must be seen.
    const open = showAll || Object.keys(form.errors).some((key) => key.startsWith('fixes.') && Number(key.slice(6)) >= SHOWN);

    const save = () => {
        form.transform((data) => ({
            fixes: data.fixes,
            tag_id: isNew || !data.group ? null : Number(data.group),
            new_group: isNew ? data.new_group : null,
        }));
        form.put(subscribers.import.save().url, { preserveScroll: true });
    };

    return (
        <PhoneLayout
            title="Check before saving"
            back={subscribers.index().url}
            className="gap-3.5 pt-1"
            footer={
                <Button size="xl" onClick={save} disabled={form.processing || !canSave || (isNew && !form.data.new_group.trim())}>
                    {form.processing && <Spinner />}
                    {saving > 0 || !canSave
                        ? `Save ${number(saving)} ${saving === 1 ? 'contact' : 'contacts'}`
                        : `Add ${number(existing)} to the group`}
                </Button>
            }
        >
            <p className="text-sm text-muted-foreground tabular-nums">
                We read {number(ready + existing + problemCount)} {ready + existing + problemCount === 1 ? 'number' : 'numbers'} from {sources[source]}.
                {repeats > 0 && ` ${number(repeats)} repeated, counted once.`}
            </p>
            <ul className="flex flex-col gap-2">
                <Line icon={CheckCheck} tone="bg-success-bg text-success">{number(ready)} ready to save</Line>
                {existing > 0 && (
                    <Line icon={RefreshCw} tone="bg-quiet text-muted-foreground">
                        {number(existing)} already in your contacts, {form.data.group ? 'added to the group only' : 'skipped'}
                    </Line>
                )}
                {problemCount > 0 && (
                    <Line icon={CircleAlert} tone="bg-warning-bg text-warning">
                        {number(problemCount)} {problemCount === 1 ? 'needs' : 'need'} a quick fix
                    </Line>
                )}
            </ul>

            {problems.length > 0 && (
                <div className="flex flex-col gap-2.5">
                    {problems.map(({ name, problem }, i) => {
                        if (i >= SHOWN && !open) return null;
                        const [reason, help] = reasons[problem] ?? ['Not a phone number'];

                        return (
                            <Field
                                key={i}
                                type="tel"
                                label={name ? `${name}: ${reason[0].toLowerCase()}${reason.slice(1)}` : reason}
                                hint={help}
                                value={form.data.fixes[i]}
                                onChange={(e) => form.setData('fixes', form.data.fixes.map((value, at) => (at === i ? e.target.value : value)))}
                                error={form.errors[`fixes.${i}`]}
                            />
                        );
                    })}
                    {hidden > 0 && !open && (
                        <button type="button" onClick={() => setShowAll(true)} className="min-h-11 self-start text-sm font-bold text-primary">
                            {hidden === 1 ? `Show the ${ordinals[SHOWN]} one` : `Show the other ${number(hidden)}`}
                        </button>
                    )}
                    <p className="text-xs text-muted-foreground">
                        Any you don't fix are left out.
                        {problemCount > problems.length && ` Only the first ${number(problems.length)} are listed here.`}
                    </p>
                </div>
            )}

            <div className="flex flex-col gap-1.5">
                <label htmlFor="group" className="text-[13px] font-semibold text-muted-foreground">Add them to</label>
                <div className={cn(fieldBox, 'relative')}>
                    {!isNew && form.data.group && (
                        <span className="ml-3 size-2.5 shrink-0 rounded-full dark:ring-1 dark:ring-white/40" style={{ background: chosen?.color || 'var(--color-breeze)' }} />
                    )}
                    <select
                        id="group"
                        value={form.data.group}
                        onChange={(e) => form.setData('group', e.target.value)}
                        className="h-11 min-w-0 flex-1 appearance-none bg-transparent pr-10 pl-2.5 text-base font-bold outline-none"
                    >
                        <option value="">No group</option>
                        {groups.map(({ id, name }) => (
                            <option key={id} value={id}>{name}</option>
                        ))}
                        <option value="new">New group…</option>
                    </select>
                    <ChevronDown className="pointer-events-none absolute right-3 size-[18px] text-muted-foreground" />
                </div>
            </div>
            {isNew && (
                <Field
                    label="Group name"
                    maxLength={50}
                    autoComplete="off"
                    value={form.data.new_group}
                    onChange={(e) => form.setData('new_group', e.target.value)}
                    error={form.errors.new_group}
                />
            )}
        </PhoneLayout>
    );
}
