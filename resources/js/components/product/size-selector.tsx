import { CircleAlert } from 'lucide-react';
import { useId } from 'react';

import type { ProductVariant } from '@/types';

type SizeSelectorProps = {
    /** The sizes of the chosen colour, smallest first. */
    variants: ProductVariant[];
    value: number | null;
    onChange: (variantId: number) => void;
    error?: string | null;
    onGuide?: () => void;
};

/**
 * Size buttons (PDP-3). Sold-out sizes cannot be chosen; the error is
 * announced (DESIGN section 9).
 */
export function SizeSelector({
    variants,
    value,
    onChange,
    error,
    onGuide,
}: SizeSelectorProps) {
    const errorId = useId();

    return (
        <div
            role="group"
            aria-label="Size"
            aria-describedby={error ? errorId : undefined}
        >
            <p className="flex min-h-control-sm items-center justify-between text-small">
                <span>Size</span>
                {onGuide && (
                    <button
                        type="button"
                        onClick={onGuide}
                        className="py-s3 text-small link-underline"
                    >
                        Size guide
                    </button>
                )}
            </p>
            <div className="grid grid-cols-[repeat(auto-fit,minmax(48px,1fr))] gap-s2">
                {variants.map((variant) => (
                    <button
                        key={variant.id}
                        type="button"
                        disabled={!variant.inStock}
                        aria-pressed={variant.id === value}
                        aria-label={
                            variant.inStock
                                ? variant.size
                                : `${variant.size}, sold out`
                        }
                        onClick={() => onChange(variant.id)}
                        className="h-control-sm border border-edge px-s2 text-ui transition-colors duration-240 hover:border-black disabled:border-hairline disabled:text-ink-muted disabled:line-through aria-pressed:border-black aria-pressed:bg-black aria-pressed:text-on-dark"
                    >
                        {variant.size}
                    </button>
                ))}
            </div>
            {error && (
                <p
                    id={errorId}
                    role="alert"
                    className="mt-s3 flex items-center gap-s2 text-small text-danger"
                >
                    <CircleAlert aria-hidden="true" className="size-4" />
                    {error}
                </p>
            )}
        </div>
    );
}
