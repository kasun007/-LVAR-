import { ChevronDown, CircleAlert } from 'lucide-react';
import { useId } from 'react';
import type { InputHTMLAttributes, SelectHTMLAttributes } from 'react';

import { cn } from '@/lib/utils';

type Common = {
    label: string;
    error?: string;
    hint?: string;
    optional?: boolean;
};

function Message({ id, error, hint }: { id: string; error?: string; hint?: string }) {
    if (error) {
        return (
            <p id={id} className="flex items-center gap-s2 text-small text-danger">
                <CircleAlert aria-hidden="true" className="size-4 shrink-0" />
                {error}
            </p>
        );
    }

    return hint ? (
        <p id={id} className="text-small text-ink-muted">
            {hint}
        </p>
    ) : null;
}

const control =
    'h-control w-full border border-edge bg-off-white px-s4 text-body hover:border-black aria-invalid:border-danger aria-invalid:shadow-[inset_0_0_0_1px_var(--color-danger)] placeholder:text-ink-muted';

/** A labelled text field; its mistake is shown and read out beside it (CHK-1). */
export function Field({ label, error, hint, optional, className, ...input }: Common & InputHTMLAttributes<HTMLInputElement>) {
    const id = useId();
    const messageId = `${id}-message`;

    return (
        <div className={cn('grid min-w-0 gap-s2', className)}>
            <label htmlFor={id} className="text-small">
                {label}
                {optional && <span className="text-ink-muted"> (optional)</span>}
            </label>
            <input
                id={id}
                aria-invalid={error ? true : undefined}
                aria-describedby={error || hint ? messageId : undefined}
                className={control}
                {...input}
            />
            <Message id={messageId} error={error} hint={hint} />
        </div>
    );
}

type SelectFieldProps = Common &
    SelectHTMLAttributes<HTMLSelectElement> & {
        options: { value: string | number; label: string }[];
        placeholder: string;
    };

export function SelectField({ label, error, hint, options, placeholder, className, ...select }: SelectFieldProps) {
    const id = useId();
    const messageId = `${id}-message`;

    return (
        <div className={cn('grid min-w-0 gap-s2', className)}>
            <label htmlFor={id} className="text-small">
                {label}
            </label>
            <span className="relative block">
                <select
                    id={id}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error || hint ? messageId : undefined}
                    className={cn(control, 'cursor-pointer appearance-none pr-s7 disabled:cursor-not-allowed disabled:text-ink-muted')}
                    {...select}
                >
                    <option value="">{placeholder}</option>
                    {options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
                <ChevronDown aria-hidden="true" className="pointer-events-none absolute top-1/2 right-s4 size-[18px] -translate-y-1/2" />
            </span>
            <Message id={messageId} error={error} hint={hint} />
        </div>
    );
}

type ChoiceListProps = {
    legend: string;
    name: string;
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string; note?: string | null; price?: string }[];
    error?: string;
};

/** Delivery and payment methods as radio choices (CHK-3, CHK-4). */
export function ChoiceList({ legend, name, value, onChange, options, error }: ChoiceListProps) {
    const id = useId();

    return (
        <fieldset className="min-w-0" aria-describedby={error ? `${id}-message` : undefined}>
            <legend className="pb-s2 text-small">{legend}</legend>
            {options.map((option) => {
                const checked = option.value === value;

                return (
                    <label
                        key={option.value}
                        className={cn(
                            'relative -mt-px flex cursor-pointer items-center gap-s4 border p-s4 first:mt-0',
                            checked ? 'z-10 border-black' : 'border-hairline',
                        )}
                    >
                        <input
                            type="radio"
                            name={name}
                            value={option.value}
                            checked={checked}
                            onChange={() => onChange(option.value)}
                            className="size-[18px] accent-black"
                        />
                        <span className="grid flex-1 gap-0.5">
                            <span className="text-ui">{option.label}</span>
                            {option.note && <span className="text-small text-ink-muted">{option.note}</span>}
                        </span>
                        {option.price && <span className="text-small tabular-nums">{option.price}</span>}
                    </label>
                );
            })}
            {error && <Message id={`${id}-message`} error={error} />}
        </fieldset>
    );
}
