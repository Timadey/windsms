import BrandIcon from '@/components/brand-icon';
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
import { Plus } from 'lucide-react';
import { useState } from 'react';
import campaigns from '../../routes/campaigns/index.ts';
import subscribers from '../../routes/subscribers/index.ts';
import tags from '../../routes/tags/index.ts';

/** One group, or everyone when there is no group. */
export default function Group({ group, total, addedThisWeek, search, people, groups }) {
    const [editing, setEditing] = useState(false);
    const [person, setPerson] = useState(null);
    const here = (query) => (group ? tags.show(group.id, { query }) : subscribers.all({ query })).url;

    return (
        <PhoneLayout
            title={group?.name ?? 'All contacts'}
            back={subscribers.index().url}
            className="gap-3"
            action={
                group && (
                    <BottomSheet
                        open={editing}
                        onOpenChange={setEditing}
                        title="Edit group"
                        trigger={
                            <button type="button" aria-label="Edit group" className="-mr-2.5 min-h-11 px-2.5 text-sm font-bold text-primary">
                                Edit
                            </button>
                        }
                    >
                        <GroupForm group={group} onDone={() => setEditing(false)} />
                    </BottomSheet>
                )
            }
        >
            <p className="text-sm text-muted-foreground tabular-nums">
                {total === 1 ? '1 person' : `${number(total)} people`}
                {addedThisWeek > 0 && ` · added ${number(addedThisWeek)} this week`}
            </p>
            <div className="flex gap-2">
                {total > 0 && (
                    <Button asChild size="xl" className="min-w-0 flex-1">
                        <Link href={campaigns.create({ query: { group: group?.id ?? 'all' } }).url}>
                            <BrandIcon name="send" className="size-5" />
                            <span className="truncate">Send to {group?.name ?? 'everyone'}</span>
                        </Link>
                    </Button>
                )}
                <AddContacts
                    groups={groups}
                    groupId={group?.id}
                    trigger={
                        <Button size="xl" variant="outline" className={total > 0 ? '' : 'flex-1'}>
                            <Plus className="size-5" strokeWidth={2.2} />
                            {total > 0 ? 'Add' : 'Add people'}
                        </Button>
                    }
                />
            </div>
            {(total > 10 || search) && (
                <SearchBox label="Search name or number" value={search} url={(text) => here({ search: text || undefined })} only={['people', 'search']} />
            )}
            {people.data.length > 0 ? (
                <ul>
                    {people.data.map((one) => (
                        <PersonRow key={one.id} person={one} onMore={() => setPerson(one)} />
                    ))}
                </ul>
            ) : (
                <p className="py-8 text-center text-sm text-muted-foreground">
                    {search ? `Nobody matches “${search}”.` : 'Nobody here yet.'}
                </p>
            )}
            <Pager page={people} back="Back" next="Next" />
            <PersonSheet key={person?.id} person={person} groups={groups} group={group} onClose={() => setPerson(null)} />
        </PhoneLayout>
    );
}
