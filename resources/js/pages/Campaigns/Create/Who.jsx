import { number } from '@/components/phone/campaign-row';
import Choice from '@/components/phone/choice';
import Segmented from '@/components/phone/segmented';
import Steps from '@/components/phone/steps';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PhoneLayout from '@/layouts/phone-layout';
import { dashboard } from '@/routes';
import { Link, router, useForm } from '@inertiajs/react';
import axios from 'axios';
import { UserPlus } from 'lucide-react';
import { useEffect, useState } from 'react';
import campaigns from '../../../routes/campaigns/index.ts';
import subscribers from '../../../routes/subscribers/index.ts';

const people = (count) => `${number(count)} ${count === 1 ? 'person' : 'people'}`;

/** Asks the server who the choice reaches: people can be in several groups. */
function useAudience(choice) {
    const [answer, setAnswer] = useState({ key: null });
    const key = JSON.stringify(choice);
    const empty = choice.recipient_type === 'manual' ? !choice.numbers.trim() : choice.recipient_type !== 'all' && choice.tag_ids.length === 0;

    useEffect(() => {
        if (empty) return;

        const stop = new AbortController();
        const timer = setTimeout(
            () =>
                axios
                    .post(campaigns.create.audience().url, JSON.parse(key), { signal: stop.signal })
                    .then(({ data }) => setAnswer({ key, ...data }))
                    .catch(() => {}),
            250,
        );
        return () => {
            clearTimeout(timer);
            stop.abort();
        };
    }, [key, empty]);

    if (empty) return { people: 0 };
    return answer.key === key ? answer : { ...answer, loading: true };
}

function footnote(audience, choice) {
    if (choice.recipient_type === 'manual') {
        const notes = [
            audience.invalid_count && `${number(audience.invalid_count)} not usable`,
            audience.typed_twice && `${number(audience.typed_twice)} repeated, counted once`,
        ].filter(Boolean);
        return notes.join(' · ');
    }
    if (!audience.repeats) return '';
    return `${number(audience.repeats)} in ${choice.tag_ids.length === 2 ? 'both groups' : 'more than one group'}, counted once`;
}

export default function Who({ groups, contacts, draft, started }) {
    const [tab, setTab] = useState(draft.recipient_type === 'manual' ? 'manual' : 'groups');
    const [everyone, setEveryone] = useState(draft.recipient_type === 'all');
    const [tagIds, setTagIds] = useState(draft.tag_ids);
    const [numbers, setNumbers] = useState(draft.numbers);
    const form = useForm({});

    const choice = {
        recipient_type: tab === 'manual' ? 'manual' : everyone ? 'all' : 'tags',
        tag_ids: tab === 'manual' || everyone ? [] : tagIds,
        numbers: tab === 'manual' ? numbers : '',
    };
    const audience = useAudience(choice);
    const count = audience.people ?? 0;

    const toggle = (id) => {
        setEveryone(false);
        setTagIds(tagIds.includes(id) ? tagIds.filter((other) => other !== id) : [...tagIds, id]);
    };
    const next = () => {
        form.transform(() => choice);
        form.put(campaigns.create.who.save().url);
    };

    return (
        <PhoneLayout
            title="New campaign"
            back={dashboard().url}
            close
            className="gap-3"
            action={
                started && (
                    <button
                        type="button"
                        onClick={() => confirm('Clear this campaign and start again?') && router.delete(campaigns.create.discard().url)}
                        className="min-h-11 text-[13px] font-bold text-primary"
                    >
                        Start again
                    </button>
                )
            }
            footer={
                <>
                    {form.errors.recipients && (
                        <p role="alert" className="text-[13px] font-semibold text-danger">{form.errors.recipients}</p>
                    )}
                    <div className="flex items-baseline justify-between gap-3" aria-live="polite">
                        <span className="font-bold tabular-nums">{people(count)}</span>
                        <span className="text-right text-xs text-muted-foreground tabular-nums">
                            {audience.loading ? 'Counting…' : footnote(audience, choice)}
                        </span>
                    </div>
                    <Button size="xl" onClick={next} disabled={form.processing || count === 0}>
                        {form.processing && <Spinner />}
                        Next: write message
                    </Button>
                </>
            }
        >
            <Steps current={1} />
            <h2 className="mt-1.5 text-[22px] font-extrabold">Who should get it?</h2>
            <Segmented
                label="How to choose people"
                value={tab}
                onChange={setTab}
                options={[
                    { value: 'groups', name: 'Contact groups' },
                    { value: 'manual', name: 'Type or paste numbers' },
                ]}
            />

            {tab === 'manual' ? (
                <div className="flex flex-col gap-1.5">
                    <label htmlFor="numbers" className="text-[13px] font-semibold text-muted-foreground">
                        Phone numbers
                    </label>
                    <textarea
                        id="numbers"
                        rows={9}
                        inputMode="tel"
                        value={numbers}
                        onChange={(e) => setNumbers(e.target.value)}
                        placeholder={'0803 456 7890\n0812 345 6789'}
                        className="w-full rounded-xl border-[1.5px] border-input bg-card p-3 text-base outline-none placeholder:text-muted-foreground focus:border-primary"
                    />
                    <p className="text-xs text-muted-foreground">One on each line, or separated by commas.</p>
                    {audience.invalid_count > 0 && !audience.loading && (
                        <p role="alert" className="rounded-xl bg-warning-bg px-3 py-2.5 text-[13px] text-warning">
                            <strong>{number(audience.invalid_count)} will be left out:</strong> {audience.invalid.join(', ')}
                            {audience.invalid_count > audience.invalid.length && ' and more'}
                        </p>
                    )}
                </div>
            ) : (
                <>
                    {contacts > 0 ? (
                        <Choice checked={everyone} onChange={() => setEveryone(!everyone)}>
                            <Group color="var(--color-slate)" name="All contacts" count={contacts} />
                        </Choice>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            You have no contacts yet. Add them first, or type a few numbers.
                        </p>
                    )}
                    {groups.map((group) => (
                        <Choice
                            key={group.id}
                            checked={!everyone && tagIds.includes(group.id)}
                            disabled={group.count === 0}
                            onChange={() => toggle(group.id)}
                        >
                            <Group {...group} />
                        </Choice>
                    ))}
                    <Link
                        href={subscribers.index().url}
                        className="flex min-h-11 items-center gap-1.5 self-start text-sm font-bold text-primary"
                    >
                        <UserPlus className="size-[18px]" />
                        Add contacts first
                    </Link>
                </>
            )}
        </PhoneLayout>
    );
}

function Group({ color, name, count }) {
    return (
        <>
            <span className="size-2.5 shrink-0 rounded-full dark:ring-1 dark:ring-white/40" style={{ background: color || 'var(--color-breeze)' }} />
            <span className="min-w-0 flex-1 truncate text-[15px] font-bold">{name}</span>
            <span className="text-sm font-semibold text-muted-foreground tabular-nums">{number(count)}</span>
        </>
    );
}
