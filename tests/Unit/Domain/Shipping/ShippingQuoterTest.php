<?php

declare(strict_types=1);

use App\Domain\Shared\Money;
use App\Domain\Shipping\Exceptions\ShippingUnavailable;
use App\Domain\Shipping\Methods\ExpressDelivery;
use App\Domain\Shipping\Methods\StandardDelivery;
use App\Domain\Shipping\ShippingQuoter;
use App\Models\District;
use App\Models\ShippingRate;

/*
| Rates live in the shipping_rates table (REQUIREMENTS section 10), so
| "express only in Colombo" is data, not code. These tests build unsaved
| models in memory: no database and no mocks.
*/

/**
 * @param  array<string, array{0: int, 1: int, 2: int}>  $rates  method => [price, min days, max days]
 */
function districtWithRates(string $name, array $rates): District
{
    $district = new District(['name' => $name, 'province' => 'Western']);

    $district->setRelation('shippingRates', collect(array_map(
        static fn (string $method, array $rate): ShippingRate => (new ShippingRate)->forceFill([
            'method' => $method,
            'price_lkr' => $rate[0],
            'min_days' => $rate[1],
            'max_days' => $rate[2],
        ]),
        array_keys($rates),
        $rates,
    )));

    return $district;
}

function quoter(): ShippingQuoter
{
    return new ShippingQuoter([new StandardDelivery, new ExpressDelivery]);
}

beforeEach(function (): void {
    $this->colombo = districtWithRates('Colombo', [
        'standard' => [450, 2, 4],
        'express' => [950, 1, 1],
    ]);
    $this->kandy = districtWithRates('Kandy', [
        'standard' => [450, 2, 4],
    ]);
    $this->nowhere = districtWithRates('Mullaitivu', []);
});

it('CHK-3 offers standard delivery everywhere it has a rate', function (): void {
    $colombo = quoter()->available($this->colombo, Money::lkr(24_500));
    $kandy = quoter()->available($this->kandy, Money::lkr(24_500));

    expect(array_map(fn ($quote) => $quote->method, $colombo))->toContain('standard')
        ->and(array_map(fn ($quote) => $quote->method, $kandy))->toContain('standard');
});

it('CHK-3 offers express delivery only in Colombo', function (): void {
    $colombo = quoter()->available($this->colombo, Money::lkr(24_500));
    $kandy = quoter()->available($this->kandy, Money::lkr(24_500));

    expect(array_map(fn ($quote) => $quote->method, $colombo))->toBe(['standard', 'express'])
        ->and(array_map(fn ($quote) => $quote->method, $kandy))->toBe(['standard']);
});

it('CHK-3 offers nothing in a district with no rate', function (): void {
    expect(quoter()->available($this->nowhere, Money::lkr(24_500)))->toBe([]);
});

it('CHK-3 prices each method from its rate', function (): void {
    $standard = quoter()->quote($this->colombo, 'standard', Money::lkr(24_500));
    $express = quoter()->quote($this->colombo, 'express', Money::lkr(24_500));

    expect($standard->price->rupees)->toBe(450)
        ->and($express->price->rupees)->toBe(950);
});

it('refuses a method the district does not have', function (): void {
    quoter()->quote($this->kandy, 'express', Money::lkr(24_500));
})->throws(ShippingUnavailable::class);

it('refuses a method that does not exist', function (): void {
    quoter()->quote($this->colombo, 'drone', Money::lkr(24_500));
})->throws(ShippingUnavailable::class);

it('refuses any method in a district with no rate', function (): void {
    quoter()->quote($this->nowhere, 'standard', Money::lkr(24_500));
})->throws(ShippingUnavailable::class);

it('PDP-6 describes the delivery time in working days', function (): void {
    $standard = quoter()->quote($this->colombo, 'standard', Money::lkr(24_500));
    $express = quoter()->quote($this->colombo, 'express', Money::lkr(24_500));

    expect($standard->estimate())->toBe('2 to 4 working days')
        ->and($express->estimate())->toBe('Next working day');
});

it('names each method for the shopper', function (): void {
    $quotes = quoter()->available($this->colombo, Money::lkr(24_500));

    expect(array_map(fn ($quote) => $quote->label, $quotes))->toBe(['Standard delivery', 'Express delivery']);
});

it('describes a fixed delivery time without a range', function (): void {
    $district = districtWithRates('Galle', ['standard' => [450, 3, 3]]);

    expect(quoter()->quote($district, 'standard', Money::lkr(1_000))->estimate())->toBe('3 working days');
});

it('refuses a direct quote for a district the method does not serve', function (): void {
    (new ExpressDelivery)->quote($this->kandy, Money::lkr(24_500));
})->throws(ShippingUnavailable::class);
