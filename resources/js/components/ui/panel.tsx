import * as Dialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { useRef } from 'react';
import type { ReactNode } from 'react';

import { IconButton } from '@/components/ui/icon-button';
import { cn } from '@/lib/utils';

type Side = 'right' | 'left' | 'top';

type PanelProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Read out when the panel opens. */
    title: string;
    /** Show the title as a heading, or keep it for screen readers only. */
    showTitle?: boolean;
    closeLabel: string;
    side: Side;
    className?: string;
    children: ReactNode;
};

const placement: Record<Side, string> = {
    right: 'inset-y-0 right-0 w-full md:w-drawer data-[state=closed]:translate-x-full',
    left: 'inset-0 data-[state=closed]:-translate-x-full',
    top: 'inset-x-0 top-0 data-[state=closed]:-translate-y-full',
};

/*
 * A modal panel that slides in from one edge. Radix supplies the behaviour
 * DESIGN section 10 asks for: focus moves in and is trapped, Escape and the
 * scrim close it, and focus returns to the control that opened it.
 * The slide takes 420ms, the bag drawer timing.
 */
export function Panel({
    open,
    onOpenChange,
    title,
    showTitle = true,
    closeLabel,
    side,
    className,
    children,
}: PanelProps) {
    // Panels open from shared state rather than a Radix trigger, and Radix
    // only returns focus to its own trigger. Remember the opener ourselves.
    const opener = useRef<HTMLElement | null>(null);

    return (
        <Dialog.Root open={open} onOpenChange={onOpenChange}>
            <Dialog.Portal>
                <Dialog.Overlay className="fixed inset-0 z-40 bg-black/45 transition-opacity duration-420 data-[state=closed]:opacity-0 data-[state=open]:animate-in data-[state=open]:fade-in-0" />
                <Dialog.Content
                    aria-describedby={undefined}
                    onOpenAutoFocus={() => {
                        opener.current =
                            document.activeElement instanceof HTMLElement
                                ? document.activeElement
                                : null;
                    }}
                    onCloseAutoFocus={(event) => {
                        event.preventDefault();
                        opener.current?.focus();
                    }}
                    className={cn(
                        'fixed z-50 flex flex-col bg-off-white shadow-lift outline-none',
                        'transition-transform duration-420 ease-[cubic-bezier(.22,.7,.2,1)]',
                        'data-[state=open]:animate-in',
                        side === 'right' && 'data-[state=open]:slide-in-from-right',
                        side === 'left' && 'data-[state=open]:slide-in-from-left',
                        side === 'top' && 'data-[state=open]:slide-in-from-top',
                        placement[side],
                        className,
                    )}
                >
                    <header className="flex items-center justify-between border-b border-hairline py-s4 pr-s3 pl-s5">
                        <Dialog.Title
                            className={cn(
                                'font-serif text-title-sm',
                                !showTitle && 'sr-only',
                            )}
                        >
                            {title}
                        </Dialog.Title>
                        <Dialog.Close asChild>
                            <IconButton icon={X} label={closeLabel} />
                        </Dialog.Close>
                    </header>
                    {children}
                </Dialog.Content>
            </Dialog.Portal>
        </Dialog.Root>
    );
}
