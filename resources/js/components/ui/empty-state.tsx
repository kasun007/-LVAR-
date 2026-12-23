import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';

type EmptyStateProps = {
    kind: 'bag' | 'wishlist';
    action: { label: string; href: string };
    onNavigate?: () => void;
};

const words = {
    bag: {
        title: 'Your bag is empty',
        text: 'Pieces you add will wait here, even if you leave and come back.',
    },
    wishlist: {
        title: 'Nothing saved yet',
        text: 'Tap the heart on any piece to keep it here.',
    },
} as const;

/** An illustrated empty bag or wishlist with a way back to products (BAG-7). */
export function EmptyState({ kind, action, onNavigate }: EmptyStateProps) {
    const { title, text } = words[kind];

    return (
        <div className="grid justify-items-center gap-s3 px-s5 py-s6 text-center">
            <svg
                viewBox="0 0 200 150"
                aria-hidden="true"
                className="mb-s3 w-[200px] fill-none stroke-charcoal [stroke-linecap:round] [stroke-linejoin:round] [stroke-width:1.3]"
            >
                {kind === 'bag' ? (
                    <>
                        <path
                            className="translate-x-[7px] translate-y-[5px] fill-beige stroke-none"
                            d="M52 60H148L158 138H42Z"
                        />
                        <path d="M52 60H148L158 138H42ZM76 78V44Q76 18 100 18Q124 18 124 44V78" />
                        <path d="M20 138H180" />
                    </>
                ) : (
                    <>
                        <path
                            className="translate-x-[7px] translate-y-[5px] fill-beige stroke-none"
                            d="M84 58L116 58Q112 80 132 138H68Q88 80 84 58Z"
                        />
                        <path d="M20 16H180M100 16Q110 16 110 25Q110 32 100 36V42L140 60H60L100 42" />
                        <path d="M84 58Q88 80 68 138H132Q112 80 116 58" />
                    </>
                )}
            </svg>
            <h2 className="font-serif text-title-sm">{title}</h2>
            <p className="max-w-[34ch] text-body text-ink-muted">{text}</p>
            <Button asChild variant="secondary" className="mt-s3">
                <Link href={action.href} onClick={onNavigate}>
                    {action.label}
                </Link>
            </Button>
        </div>
    );
}
