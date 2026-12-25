type OrderTotalsProps = {
    subtotal: string;
    /** null until delivery is known, at checkout. */
    shipping: string | null;
    shippingLabel?: string;
    total: string;
};

/** BAG-3: subtotal, delivery and total, as worked out by the server. */
export function OrderTotals({
    subtotal,
    shipping,
    shippingLabel = 'Delivery',
    total,
}: OrderTotalsProps) {
    return (
        <dl className="grid gap-s2" aria-live="polite">
            <div className="flex justify-between text-small">
                <dt>Subtotal</dt>
                <dd className="tabular-nums">{subtotal}</dd>
            </div>
            <div className="flex justify-between text-small">
                <dt>{shippingLabel}</dt>
                <dd className="tabular-nums">
                    {shipping ?? 'Calculated at checkout'}
                </dd>
            </div>
            <div className="mt-s2 flex justify-between border-t border-edge pt-s3 text-ui">
                <dt>Total</dt>
                <dd className="tabular-nums">{total}</dd>
            </div>
        </dl>
    );
}
