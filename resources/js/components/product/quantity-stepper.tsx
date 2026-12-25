import { Minus, Plus } from 'lucide-react';

type QuantityStepperProps = {
    value: number;
    onChange: (value: number) => void;
    min?: number;
    max?: number;
    label?: string;
};

export function QuantityStepper({
    value,
    onChange,
    min = 1,
    max = 10,
    label = 'Quantity',
}: QuantityStepperProps) {
    return (
        <div
            role="group"
            aria-label={label}
            className="inline-grid h-control-sm grid-cols-[44px_36px_44px] items-center border border-edge"
        >
            <button
                type="button"
                aria-label="Remove one"
                disabled={value <= min}
                onClick={() => onChange(value - 1)}
                className="grid h-full place-items-center disabled:text-edge"
            >
                <Minus
                    aria-hidden="true"
                    className="size-4"
                    strokeWidth={1.5}
                />
            </button>
            <output
                aria-live="polite"
                className="text-center text-ui tabular-nums"
            >
                {value}
            </output>
            <button
                type="button"
                aria-label="Add one"
                disabled={value >= max}
                onClick={() => onChange(value + 1)}
                className="grid h-full place-items-center disabled:text-edge"
            >
                <Plus aria-hidden="true" className="size-4" strokeWidth={1.5} />
            </button>
        </div>
    );
}
