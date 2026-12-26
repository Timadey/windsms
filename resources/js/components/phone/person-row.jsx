import { cn } from '@/lib/utils';
import { Ellipsis } from 'lucide-react';
import { initials } from './account-menu.jsx';

const tones = ['bg-muted text-primary', 'bg-warning-bg text-warning', 'bg-success-bg text-success'];

/** 08031234521 → 0803 123 4521 */
export const spaced = (phone) => phone.replace(/^(\d{4})(\d{3})(\d{4})$/, '$1 $2 $3');

export default function PersonRow({ person, onMore }) {
    return (
        <li className="flex min-h-[60px] items-center gap-3 border-b">
            <span
                aria-hidden="true"
                className={cn('flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-bold', tones[person.id % tones.length])}
            >
                {initials(person.name) || '#'}
            </span>
            <span className="min-w-0 flex-1">
                <span className="block truncate text-[15px] font-bold">{person.name || 'No name'}</span>
                <span className="block text-[13px] text-muted-foreground tabular-nums">{spaced(person.phone)}</span>
            </span>
            <button
                type="button"
                aria-label={`More for ${person.name || spaced(person.phone)}`}
                onClick={onMore}
                className="-mr-2.5 flex size-11 items-center justify-center rounded-xl text-muted-foreground hover:bg-muted"
            >
                <Ellipsis className="size-5" />
            </button>
        </li>
    );
}
