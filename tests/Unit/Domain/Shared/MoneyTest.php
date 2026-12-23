<?php

declare(strict_types=1);

use App\Domain\Shared\Money;

it('adds two amounts', function (): void {
    $sum = Money::lkr(24_500)->plus(Money::lkr(450));

    expect($sum->rupees)->toBe(24_950);
});

it('multiplies by a quantity', function (): void {
    $total = Money::lkr(18_900)->times(2);

    expect($total->rupees)->toBe(37_800);
});

it('compares by amount', function (): void {
    expect(Money::lkr(450)->equals(Money::lkr(450)))->toBeTrue()
        ->and(Money::lkr(450)->equals(Money::lkr(950)))->toBeFalse();
});

it('refuses a negative amount', function (): void {
    Money::lkr(-1);
})->throws(InvalidArgumentException::class, 'Money cannot be negative.');

it('refuses a negative quantity', function (): void {
    Money::lkr(450)->times(-1);
})->throws(InvalidArgumentException::class);

it('starts from zero', function (): void {
    expect(Money::zero()->rupees)->toBe(0);
});

it('formats amounts the same way as the browser', function (int $rupees, string $formatted): void {
    expect(Money::lkr($rupees)->format())->toBe($formatted);
})->with(function (): array {
    $fixture = json_decode(
        (string) file_get_contents(dirname(__DIR__, 3).'/fixtures/money-format.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    return array_map(
        static fn (array $case): array => [$case['rupees'], $case['formatted']],
        $fixture['cases'],
    );
});

it('formats 24500 as LKR 24,500 and 0 as LKR 0', function (): void {
    expect(Money::lkr(24_500)->format())->toBe('LKR 24,500')
        ->and(Money::lkr(0)->format())->toBe('LKR 0');
});

it('writes the two-decimal amount payment gateways expect', function (int $rupees, string $decimal): void {
    expect(Money::lkr($rupees)->toDecimalString())->toBe($decimal);
})->with([
    [0, '0.00'],
    [450, '450.00'],
    [24_500, '24500.00'],
    [1_234_567, '1234567.00'],
]);
