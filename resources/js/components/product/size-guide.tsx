import { Modal } from '@/components/ui/modal';

/** Body measurements in centimetres. Confirm with the client before launch. */
const SIZES = [
    ['XS', 80, 62, 88],
    ['S', 84, 66, 92],
    ['M', 88, 70, 96],
    ['L', 94, 76, 102],
    ['XL', 100, 82, 108],
] as const;

/**
 * PDP-4: opens over the page. The shopper's colour and size stay as they
 * were, because they live in the page beneath.
 */
export function SizeGuide({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Modal
            open={open}
            onOpenChange={onOpenChange}
            title="Size guide"
            closeLabel="Close size guide"
            className="max-w-[560px]"
        >
            <div className="grid gap-s4 px-s5 pt-s3 pb-s6">
                <p className="text-body text-ink-muted">
                    Body measurements in centimetres. If you are between sizes,
                    choose the larger for a relaxed fit.
                </p>
                <table className="w-full text-small">
                    <caption className="sr-only">
                        Body measurements by size
                    </caption>
                    <thead>
                        <tr className="bg-ivory text-ink-muted">
                            <th
                                scope="col"
                                className="px-s3 py-s3 text-left font-normal"
                            >
                                Size
                            </th>
                            <th
                                scope="col"
                                className="px-s3 py-s3 text-right font-normal"
                            >
                                Bust
                            </th>
                            <th
                                scope="col"
                                className="px-s3 py-s3 text-right font-normal"
                            >
                                Waist
                            </th>
                            <th
                                scope="col"
                                className="px-s3 py-s3 text-right font-normal"
                            >
                                Hip
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {SIZES.map(([size, bust, waist, hip]) => (
                            <tr key={size} className="border-b border-hairline">
                                <th
                                    scope="row"
                                    className="px-s3 py-s3 text-left font-normal"
                                >
                                    {size}
                                </th>
                                <td className="px-s3 py-s3 text-right tabular-nums">
                                    {bust}
                                </td>
                                <td className="px-s3 py-s3 text-right tabular-nums">
                                    {waist}
                                </td>
                                <td className="px-s3 py-s3 text-right tabular-nums">
                                    {hip}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                <p className="text-small text-ink-muted">
                    Accessories come in one size.
                </p>
            </div>
        </Modal>
    );
}
