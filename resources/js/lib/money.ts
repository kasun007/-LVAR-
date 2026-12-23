const grouping = new Intl.NumberFormat('en-US', {
    maximumFractionDigits: 0,
    useGrouping: true,
});

/**
 * "LKR 24,500". Must match Money::format() in app/Domain/Shared/Money.php;
 * both are tested against tests/fixtures/money-format.json.
 *
 * Only for showing amounts the server has already worked out. The browser
 * never calculates a price or total that is acted on.
 */
export function formatLKR(rupees: number): string {
    if (!Number.isInteger(rupees) || rupees < 0) {
        throw new RangeError(`Not a whole, positive rupee amount: ${rupees}`);
    }

    return `LKR ${grouping.format(rupees)}`;
}
