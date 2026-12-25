import { router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useState } from 'react';

import { IconButton } from '@/components/ui/icon-button';
import { useDrawers } from '@/hooks/use-drawers';
import { cn } from '@/lib/utils';
import type { AddedToBag } from '@/types';

type Toast =
    | { id: number; kind: 'added'; added: AddedToBag }
    | {
          id: number;
          kind: 'message';
          tone: 'success' | 'error' | 'info';
          message: string;
      };

const DISMISS_AFTER = 6000;

/**
 * BAG-6 and errors: a quiet card in the corner naming what was added, or
 * saying what went wrong. Read out by screen readers.
 */
export function StoreToasts() {
    const [toasts, setToasts] = useState<Toast[]>([]);
    const drawers = useDrawers();

    useEffect(
        () =>
            router.on('flash', (event) => {
                const flash = event.detail.flash;
                const id = Date.now();
                const next: Toast[] = [];

                if (flash.added) {
                    next.push({ id, kind: 'added', added: flash.added });
                }

                if (flash.toast) {
                    next.push({
                        id: id + 1,
                        kind: 'message',
                        tone: flash.toast.type,
                        message: flash.toast.message,
                    });
                }

                if (next.length > 0) {
                    setToasts((current) => [...current, ...next].slice(-3));
                    window.setTimeout(
                        () =>
                            setToasts((current) =>
                                current.filter(
                                    (toast) =>
                                        !next.some(
                                            (item) => item.id === toast.id,
                                        ),
                                ),
                            ),
                        DISMISS_AFTER,
                    );
                }
            }),
        [],
    );

    const dismiss = (id: number) =>
        setToasts((current) => current.filter((toast) => toast.id !== id));

    return (
        <div
            aria-live="polite"
            role="status"
            className={cn(
                'pointer-events-none fixed right-s4 bottom-s4 z-[60] grid w-[min(calc(100vw-32px),380px)] gap-s3',
                // The open bag already shows what was added; keep the
                // message for screen readers without covering the drawer.
                drawers.open === 'bag' && 'sr-only',
            )}
        >
            {toasts.map((toast) => (
                <div
                    key={toast.id}
                    className="pointer-events-auto grid grid-cols-[auto_1fr_auto] items-start gap-s4 bg-off-white p-s3 shadow-lift"
                >
                    {toast.kind === 'added' ? (
                        <>
                            {toast.added.imageUrl ? (
                                <img
                                    src={toast.added.imageUrl}
                                    alt=""
                                    className="aspect-3/4 w-16 object-cover"
                                />
                            ) : (
                                <span className="aspect-3/4 w-16 bg-beige" />
                            )}
                            <div className="pt-s1">
                                <p className="text-ui">Added to your bag</p>
                                <p className="text-small text-ink-muted">
                                    {toast.added.name}
                                    <br />
                                    {toast.added.colour}, size{' '}
                                    {toast.added.size}
                                </p>
                                <button
                                    type="button"
                                    onClick={() => {
                                        dismiss(toast.id);
                                        drawers.show('bag');
                                    }}
                                    className="py-s2 text-small link-underline"
                                >
                                    View bag
                                </button>
                            </div>
                        </>
                    ) : (
                        <>
                            <span
                                aria-hidden="true"
                                className={
                                    toast.tone === 'error'
                                        ? 'mt-s2 size-2 bg-danger'
                                        : 'mt-s2 size-2 bg-success'
                                }
                            />
                            <p className="py-s1 text-small">{toast.message}</p>
                        </>
                    )}
                    <IconButton
                        icon={X}
                        label="Dismiss"
                        onClick={() => dismiss(toast.id)}
                    />
                </div>
            ))}
        </div>
    );
}
