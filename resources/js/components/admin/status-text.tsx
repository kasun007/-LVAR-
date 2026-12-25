import { cn } from '@/lib/utils';

const TONES: Record<string, 'success' | 'caution' | 'danger' | 'plain'> = {
    payment_pending: 'caution',
    delivered: 'success',
    cancelled: 'danger',
    'In stock': 'success',
    'Low stock': 'caution',
    'Sold out': 'danger',
    published: 'success',
    draft: 'caution',
    archived: 'plain',
};

/** A status as a coloured square and a word; never colour alone (DESIGN section 10). */
export function StatusText({
    value,
    label,
}: {
    value: string;
    label?: string;
}) {
    const tone = TONES[value] ?? 'plain';

    return (
        <span
            className={cn(
                'inline-flex items-center gap-s2 text-small whitespace-nowrap',
                tone === 'success' && 'text-success',
                tone === 'caution' && 'text-caution',
                tone === 'danger' && 'text-danger',
            )}
        >
            <i aria-hidden="true" className="size-[7px] bg-current" />
            {label ?? value}
        </span>
    );
}
