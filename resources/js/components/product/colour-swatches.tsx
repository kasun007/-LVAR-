import { cn } from '@/lib/utils';
import type { ProductColour } from '@/types';

type ColourSwatchesProps = {
    colours: Pick<ProductColour, 'id' | 'name' | 'hex'>[];
    value: number;
    onChange: (colourId: number) => void;
    /** The small dots under a product card. */
    small?: boolean;
    label?: string;
};

/**
 * Round colour swatches (CAT-1, PDP-3). The swatch colour comes from the
 * product data, so it is set inline; everything else uses the theme.
 */
export function ColourSwatches({
    colours,
    value,
    onChange,
    small = false,
    label = 'Colour',
}: ColourSwatchesProps) {
    const current = colours.find((colour) => colour.id === value);

    return (
        <div role="group" aria-label={label}>
            {!small && (
                <p className="flex min-h-control-sm items-center gap-s2 text-small">
                    <span>{label}</span>
                    <span className="text-ink-muted">{current?.name}</span>
                </p>
            )}
            <div
                className={cn(
                    'flex flex-wrap',
                    small ? '-ml-[7px]' : '-ml-[9px]',
                )}
            >
                {colours.map((colour) => {
                    const selected = colour.id === value;

                    return (
                        <button
                            key={colour.id}
                            type="button"
                            aria-label={colour.name}
                            aria-pressed={selected}
                            onClick={() => onChange(colour.id)}
                            className={cn(
                                'grid place-items-center rounded-full',
                                small ? 'size-7' : 'size-control-sm',
                            )}
                        >
                            <span
                                style={{ backgroundColor: colour.hex }}
                                className={cn(
                                    'rounded-full ring-offset-off-white transition-shadow duration-240',
                                    'shadow-[inset_0_0_0_1px_var(--color-edge)]',
                                    small ? 'size-3.5' : 'size-[26px]',
                                    selected &&
                                        (small
                                            ? 'ring-1 ring-black ring-offset-2'
                                            : 'ring-[1.5px] ring-black ring-offset-[3px]'),
                                )}
                            />
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
