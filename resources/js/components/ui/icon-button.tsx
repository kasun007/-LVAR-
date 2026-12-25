import type { LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';

import { cn } from '@/lib/utils';

type IconButtonProps = Omit<ComponentProps<'button'>, 'children'> & {
    icon: LucideIcon;
    /** Spoken name of the control (NAV-2). Required: the icon has no text. */
    label: string;
    /** A count shown in a round badge, such as items in the bag. */
    count?: number;
    /** Fills the icon, for toggles such as the wishlist heart. */
    filled?: boolean;
};

/** A 44px square button with one icon and a spoken label. */
export function IconButton({
    icon: Icon,
    label,
    count,
    filled = false,
    className,
    type = 'button',
    ...props
}: IconButtonProps) {
    const spoken =
        count === undefined
            ? label
            : `${label}, ${count} ${count === 1 ? 'item' : 'items'}`;

    return (
        <button
            type={type}
            aria-label={spoken}
            className={cn(
                'relative grid size-control-sm place-items-center text-current',
                className,
            )}
            {...props}
        >
            <Icon
                aria-hidden="true"
                className="size-5"
                strokeWidth={1.5}
                fill={filled ? 'currentColor' : 'none'}
            />
            {count !== undefined && count > 0 && (
                <span
                    aria-hidden="true"
                    className="absolute top-[3px] right-px min-w-[18px] rounded-full bg-black px-1 py-px text-center text-micro text-on-dark tabular-nums [[data-overlay]_&]:bg-on-dark [[data-overlay]_&]:text-black"
                >
                    {count}
                </span>
            )}
        </button>
    );
}
