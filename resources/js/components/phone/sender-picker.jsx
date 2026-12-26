import BrandIcon from '@/components/brand-icon';
import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { Check, ChevronDown, Plus } from 'lucide-react';
import { useState } from 'react';
import senderIdRoutes from '../../routes/sender-ids/index.ts';
import BottomSheet from './bottom-sheet.jsx';
import Chip from './chip.jsx';

/** Who the message says it is from. No `sharedSender` means it must be their own. */
export default function SenderPicker({ senderIds, sharedSender, value, onChange, error }) {
    const [open, setOpen] = useState(false);
    const options = [
        ...senderIds.map((sender) => ({
            value: sender.sender_id,
            name: sender.sender_id,
            chip: sender.status === 'approved' ? ['green', 'Approved'] : ['amber', 'Being checked'],
            disabled: sender.status !== 'approved',
        })),
        ...(sharedSender ? [{ value: null, name: sharedSender, chip: ['grey', 'Shared'], hint: 'Used until your own sender ID is approved.' }] : []),
    ];
    const chosen = options.find((option) => option.value === value) ?? { name: 'Choose a sender ID' };

    return (
        <div className="flex flex-col gap-1.5">
            <span className="text-[13px] font-semibold text-muted-foreground">Send as</span>
            <BottomSheet
                open={open}
                onOpenChange={setOpen}
                title="Send as"
                trigger={
                    <button
                        type="button"
                        className="flex min-h-12 items-center gap-2.5 rounded-[10px] border-[1.5px] border-input bg-card px-3 text-left text-[15px] font-bold"
                    >
                        <BrandIcon name="sender-id" className="text-primary" />
                        <span className="flex-1">{chosen.name}</span>
                        {chosen.chip && <Chip tone={chosen.chip[0]}>{chosen.chip[1]}</Chip>}
                        <ChevronDown className="size-[18px] text-muted-foreground" />
                    </button>
                }
            >
                {options.map((option) => (
                    <button
                        key={option.name + option.value}
                        type="button"
                        disabled={option.disabled}
                        onClick={() => {
                            onChange(option.value);
                            setOpen(false);
                        }}
                        className="flex min-h-[60px] items-center gap-3 border-b text-left disabled:opacity-60"
                    >
                        <Check className={cn('size-5 text-primary', option !== chosen && 'invisible')} />
                        <span className="flex-1">
                            <span className="block text-[15px] font-bold">{option.name}</span>
                            {option.hint && <span className="block text-[13px] text-muted-foreground">{option.hint}</span>}
                        </span>
                        <Chip tone={option.chip[0]}>{option.chip[1]}</Chip>
                    </button>
                ))}
                <Link href={senderIdRoutes.create().url} className="flex min-h-13 items-center gap-2 text-sm font-bold text-primary">
                    <Plus className="size-5" />
                    Request a sender ID (24 to 72 hours)
                </Link>
            </BottomSheet>
            {error && <p role="alert" className="text-xs font-semibold text-danger">{error}</p>}
        </div>
    );
}
