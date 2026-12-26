import * as Dialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';

/** Slides up from the bottom, where a thumb can reach it. */
export default function BottomSheet({ open, onOpenChange, trigger, title, children }) {
    return (
        <Dialog.Root open={open} onOpenChange={onOpenChange}>
            {trigger && <Dialog.Trigger asChild>{trigger}</Dialog.Trigger>}
            <Dialog.Portal>
                <Dialog.Overlay className="fixed inset-0 z-40 bg-ink/45 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0" />
                <Dialog.Content
                    aria-describedby={undefined}
                    className="fixed inset-x-0 bottom-0 z-50 mx-auto flex max-h-[90svh] w-full max-w-xl flex-col overflow-y-auto rounded-t-3xl bg-card px-5 pt-2.5 pb-[max(1.75rem,env(safe-area-inset-bottom))] leading-[1.45] outline-none data-[state=closed]:animate-out data-[state=closed]:slide-out-to-bottom data-[state=open]:animate-in data-[state=open]:slide-in-from-bottom motion-reduce:animate-none md:bottom-6 md:rounded-3xl"
                >
                    <span
                        aria-hidden="true"
                        className="mb-2 h-1 w-10 shrink-0 self-center rounded bg-input"
                    />
                    <div className="mb-1 flex items-center justify-between">
                        <Dialog.Title className="font-display text-[22px] font-extrabold tracking-tight">
                            {title}
                        </Dialog.Title>
                        <Dialog.Close
                            aria-label="Close"
                            className="-mr-2.5 flex size-11 items-center justify-center rounded-xl hover:bg-muted"
                        >
                            <X className="size-[22px]" strokeWidth={2.2} />
                        </Dialog.Close>
                    </div>
                    {children}
                </Dialog.Content>
            </Dialog.Portal>
        </Dialog.Root>
    );
}
