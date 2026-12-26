import AddContacts from '@/components/contacts/add-contacts';
import GroupForm from '@/components/contacts/group-form';
import PersonSheet from '@/components/contacts/person-sheet';
import BottomSheet from '@/components/phone/bottom-sheet';
import { number } from '@/components/phone/campaign-row';
import Pager from '@/components/phone/pager';
import PersonRow from '@/components/phone/person-row';
import SearchBox from '@/components/phone/search-box';
import { Button } from '@/components/ui/button';
import PhoneLayout from '@/layouts/phone-layout';
import { Link } from '@inertiajs/react';
import { ChevronRight, Plus, Users } from 'lucide-react';
import { useState } from 'react';
import subscribers from '../../routes/subscribers/index.ts';
import tags from '../../routes/tags/index.ts';

export default function Contacts({ total, groups, search, people }) {
    const [person, setPerson] = useState(null);
    const [creating, setCreating] = useState(false);

    return (
        <PhoneLayout
            title="Contacts"
            tab="contacts"
            className="gap-3.5 pt-3"
            floating={
                <AddContacts
                    groups={groups}
                    trigger={
                        <Button size="xl" className="h-[52px] rounded-2xl shadow-[0_6px_16px_rgba(27,102,201,0.32)]">
                            <Plus className="size-5" strokeWidth={2.2} />
                            Add contacts
                        </Button>
                    }
                />
            }
        >
            <SearchBox
                label="Search name or number"
                value={search}
                url={(text) => subscribers.index({ query: { search: text || undefined } }).url}
                only={['people', 'search']}
            />
            {people ? (
                <>
                    {people.data.length > 0 ? (
                        <ul>
                            {people.data.map((one) => (
                                <PersonRow key={one.id} person={one} onMore={() => setPerson(one)} />
                            ))}
                        </ul>
                    ) : (
                        <p className="py-8 text-center text-sm text-muted-foreground">Nobody matches “{search}”.</p>
                    )}
                    <Pager page={people} back="Back" next="Next" />
                </>
            ) : (
                <>
                    <Link href={subscribers.all().url} className="flex min-h-16 items-center gap-3 rounded-2xl border bg-card px-3.5">
                        <span className="flex size-10 items-center justify-center rounded-xl bg-muted text-primary">
                            <Users className="size-[22px]" strokeWidth={1.8} />
                        </span>
                        <span className="flex-1">
                            <span className="block text-[15px] font-bold">All contacts</span>
                            <span className="block text-[13px] text-muted-foreground tabular-nums">
                                {total === 1 ? '1 person' : `${number(total)} people`}
                            </span>
                        </span>
                        <ChevronRight className="size-[18px] text-muted-foreground" />
                    </Link>
                    <div className="flex items-center justify-between">
                        <h2 className="font-sans text-[15px] font-bold tracking-normal">Groups</h2>
                        <BottomSheet
                            open={creating}
                            onOpenChange={setCreating}
                            title="New group"
                            trigger={
                                <button type="button" className="flex min-h-11 items-center gap-1 text-[13px] font-bold text-primary">
                                    <Plus className="size-4" strokeWidth={2.2} />
                                    New group
                                </button>
                            }
                        >
                            <GroupForm onDone={() => setCreating(false)} />
                        </BottomSheet>
                    </div>
                    {groups.length > 0 ? (
                        <ul className="rounded-2xl border bg-card px-3.5">
                            {groups.map((group) => (
                                <li key={group.id} className="border-b last:border-b-0">
                                    <Link href={tags.show(group.id).url} className="flex min-h-[60px] items-center gap-3">
                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-muted">
                                            <span className="size-3 rounded-full dark:ring-1 dark:ring-white/40" style={{ background: group.color || 'var(--color-breeze)' }} />
                                        </span>
                                        <span className="min-w-0 flex-1 truncate text-[15px] font-bold">{group.name}</span>
                                        <span className="text-sm font-semibold text-muted-foreground tabular-nums">{number(group.count)}</span>
                                        <ChevronRight className="size-[18px] shrink-0 text-muted-foreground" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="rounded-2xl border border-dashed border-input p-4 text-sm text-muted-foreground">
                            Put people in groups, like “Regulars” or “Wholesale”, to message just them.
                        </p>
                    )}
                </>
            )}
            <PersonSheet key={person?.id} person={person} groups={groups} onClose={() => setPerson(null)} />
        </PhoneLayout>
    );
}
