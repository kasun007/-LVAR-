<?php

declare(strict_types=1);

use App\Domain\Bag\BagCalculator;
use App\Domain\Bag\Data\BagLine;
use App\Domain\Shared\Money;

it('BAG-3 gives zero for an empty bag', function (): void {
    $totals = (new BagCalculator)->calculate(lines: [], shipping: null);

    expect($totals->subtotal->rupees)->toBe(0)
        ->and($totals->total->rupees)->toBe(0)
        ->and($totals->itemCount)->toBe(0);
});

it('BAG-3 totals one line', function (): void {
    $totals = (new BagCalculator)->calculate(
        lines: [new BagLine(Money::lkr(24_500), quantity: 1)],
        shipping: null,
    );

    expect($totals->subtotal->rupees)->toBe(24_500);
});

it('BAG-3 totals several lines', function (): void {
    $totals = (new BagCalculator)->calculate(
        lines: [
            new BagLine(Money::lkr(24_500), quantity: 1),
            new BagLine(Money::lkr(7_900), quantity: 1),
            new BagLine(Money::lkr(14_900), quantity: 1),
        ],
        shipping: null,
    );

    expect($totals->subtotal->rupees)->toBe(47_300);
});

it('BAG-3 multiplies a line by its quantity', function (): void {
    $totals = (new BagCalculator)->calculate(
        lines: [new BagLine(Money::lkr(18_900), quantity: 2)],
        shipping: null,
    );

    expect($totals->subtotal->rupees)->toBe(37_800)
        ->and($totals->itemCount)->toBe(2);
});

it('CHK-5 adds delivery to the bag total', function (): void {
    $totals = (new BagCalculator)->calculate(
        lines: [
            new BagLine(Money::lkr(24_500), quantity: 1),
            new BagLine(Money::lkr(18_900), quantity: 2),
        ],
        shipping: Money::lkr(450),
    );

    expect($totals->subtotal->rupees)->toBe(62_300)
        ->and($totals->total->rupees)->toBe(62_750);
});

it('BAG-3 leaves delivery unknown until a district is chosen', function (): void {
    $totals = (new BagCalculator)->calculate(
        lines: [new BagLine(Money::lkr(24_500), quantity: 1)],
        shipping: null,
    );

    expect($totals->shipping)->toBeNull()
        ->and($totals->total->rupees)->toBe(24_500);
});

it('counts every item, not every line', function (): void {
    $totals = (new BagCalculator)->calculate(
        lines: [
            new BagLine(Money::lkr(24_500), quantity: 1),
            new BagLine(Money::lkr(18_900), quantity: 3),
        ],
        shipping: null,
    );

    expect($totals->itemCount)->toBe(4);
});

it('refuses a line with no items', function (): void {
    new BagLine(Money::lkr(24_500), quantity: 0);
})->throws(InvalidArgumentException::class);

it('gives each line its own total', function (): void {
    expect((new BagLine(Money::lkr(18_900), quantity: 2))->total()->rupees)->toBe(37_800);
});
