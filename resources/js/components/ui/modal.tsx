import * as Dialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { useRef } from 'react';
import type { ReactNode } from 'react';

import { IconButton } from '@/components/ui/icon-button';
import { cn } from '@/lib/utils';

type ModalProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    showTitle?: boolean;
    closeLabel: string;
    className?: string;
    children: ReactNode;
};

/**
 * A dialog in the middle of the screen: quick view, size guide and image
 * zoom. Focus is trapped, Escape closes it, and focus returns to whatever
 * opened it.
 */
export function Modal({
    open,
    onOpenChange,
    title,
    showTitle = true,
    closeLabel,
    className,
    children,
}: ModalProps) {
    const opener = useRef<HTMLElement | null>(null);

    return (
        <Dialog.Root open={open} onOpenChange={onOpenChange}>
            <Dialog.Portal>
                <Dialog.Overlay className="fixed inset-0 z-40 bg-black/45 data-[state=open]:animate-in data-[state=open]:fade-in-0" />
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
                        'fixed top-1/2 left-1/2 z-50 max-h-[calc(100svh-32px)] w-[calc(100vw-32px)] -translate-x-1/2 -translate-y-1/2 overflow-y-auto bg-off-white shadow-lift outline-none',
                        'data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95',
                        className,
                    )}
                >
                    <Dialog.Title
                        className={cn(
                            'px-s5 pt-s5 font-serif text-title-sm',
                            !showTitle && 'sr-only',
                        )}
                    >
                        {title}
                    </Dialog.Title>
                    <Dialog.Close asChild>
                        <IconButton
                            icon={X}
                            label={closeLabel}
                            className="absolute top-s2 right-s2 z-10 bg-off-white"
                        />
                    </Dialog.Close>
                    {children}
                </Dialog.Content>
            </Dialog.Portal>
        </Dialog.Root>
    );
}
