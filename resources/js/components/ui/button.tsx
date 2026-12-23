import { Slot } from '@radix-ui/react-slot';
import { cva } from 'class-variance-authority';
import type { VariantProps } from 'class-variance-authority';
import type * as React from 'react';

import { cn } from '@/lib/utils';

/*
 * The store's one button. Variants follow design-reference/source:
 *   primary    black block, the main action on a screen
 *   secondary  outlined, turns black on hover
 *   quiet      underlined text
 *   line       caps label with a drawn underline, used over photographs
 * The starter kit's names (default, outline, ghost, link) map onto these so
 * the account screens keep working without a second button component.
 * Buttons use sentence case; only `line` is set in capitals.
 */
const buttonVariants = cva(
    [
        'inline-flex items-center justify-center gap-s2 whitespace-nowrap border border-transparent text-ui',
        'transition-[background-color,color,border-color,background-size] duration-240',
        'disabled:pointer-events-none disabled:border-hairline disabled:bg-ivory disabled:text-ink-muted',
        "[&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-5",
        'aria-invalid:border-danger',
    ],
    {
        variants: {
            variant: {
                primary: 'bg-black text-on-dark hover:bg-charcoal',
                secondary:
                    'border-edge text-charcoal hover:border-black hover:bg-black hover:text-on-dark',
                quiet: 'h-auto px-0 text-charcoal underline decoration-1 underline-offset-[5px] hover:decoration-2',
                line: [
                    'h-control-sm px-s2 text-caps uppercase',
                    'bg-[linear-gradient(currentColor,currentColor)] bg-size-[100%_1px] bg-position-[50%_calc(100%-6px)] bg-no-repeat',
                    'hover:bg-size-[calc(100%-28px)_1px]',
                ],
                destructive: 'bg-danger text-on-dark hover:bg-charcoal',
                // Starter kit names.
                default: 'bg-black text-on-dark hover:bg-charcoal',
                outline:
                    'border-edge text-charcoal hover:border-black hover:bg-black hover:text-on-dark',
                ghost: 'text-charcoal hover:bg-ivory',
                link: 'h-auto px-0 text-charcoal underline decoration-1 underline-offset-[5px] hover:decoration-2',
            },
            size: {
                default: 'h-control px-8',
                lg: 'h-control px-8',
                sm: 'h-control-sm px-5',
                icon: 'size-control-sm p-0',
            },
            full: {
                true: 'w-full',
            },
            onDark: {
                true: 'focus-visible:outline-on-dark',
            },
        },
        compoundVariants: [
            { variant: 'line', onDark: true, className: 'text-on-dark' },
            {
                variant: 'primary',
                onDark: true,
                className: 'bg-on-dark text-black hover:bg-beige',
            },
            {
                variant: 'secondary',
                onDark: true,
                className:
                    'border-on-dark text-on-dark hover:bg-on-dark hover:text-black',
            },
        ],
        defaultVariants: {
            variant: 'primary',
            size: 'default',
        },
    },
);

type ButtonProps = React.ComponentProps<'button'> &
    VariantProps<typeof buttonVariants> & {
        asChild?: boolean;
    };

function Button({
    className,
    variant,
    size,
    full,
    onDark,
    asChild = false,
    type,
    ...props
}: ButtonProps) {
    const Comp = asChild ? Slot : 'button';

    return (
        <Comp
            data-slot="button"
            // A plain <button> defaults to "submit"; make that a choice.
            type={asChild ? undefined : (type ?? 'button')}
            className={cn(
                buttonVariants({ variant, size, full, onDark }),
                className,
            )}
            {...props}
        />
    );
}

export { Button, buttonVariants };
export type { ButtonProps };
