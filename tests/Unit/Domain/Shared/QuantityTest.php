<?php

declare(strict_types=1);

use App\Domain\Shared\Quantity;

it('holds a positive whole number', function (): void {
    expect(Quantity::of(3)->value)->toBe(3);
});

it('refuses zero and negative quantities', function (int $value): void {
    Quantity::of($value);
})->with([0, -1])->throws(InvalidArgumentException::class);

it('adds two quantities', function (): void {
    expect(Quantity::of(2)->plus(Quantity::of(3))->value)->toBe(5);
});

it('BAG-5 caps a quantity at the stock left', function (int $wanted, int $stock, int $expected): void {
    expect(Quantity::of($wanted)->capAt($stock)->value)->toBe($expected);
})->with([
    'under stock' => [2, 5, 2],
    'at stock' => [5, 5, 5],
    'over stock' => [7, 5, 5],
]);

it('cannot cap below one', function (): void {
    Quantity::of(2)->capAt(0);
})->throws(InvalidArgumentException::class);
