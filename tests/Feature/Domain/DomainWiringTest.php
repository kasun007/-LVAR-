<?php

declare(strict_types=1);

use App\Domain\Payments\Gateways\PayHere\PayHereSignature;
use App\Domain\Shared\Money;
use App\Domain\Shipping\ShippingQuoter;
use App\Models\District;
use App\Models\ShippingRate;
use Illuminate\Database\Eloquent\MassAssignmentException;

it('CHK-3 builds the shipping quoter with standard first, then express', function (): void {
    $district = new District(['name' => 'Colombo', 'province' => 'Western']);
    $district->setRelation('shippingRates', collect([
        (new ShippingRate)->forceFill(['method' => 'express', 'price_lkr' => 950, 'min_days' => 1, 'max_days' => 1]),
        (new ShippingRate)->forceFill(['method' => 'standard', 'price_lkr' => 450, 'min_days' => 2, 'max_days' => 4]),
    ]));

    $quotes = app(ShippingQuoter::class)->available($district, Money::lkr(1_000));

    expect(array_map(fn ($quote) => $quote->method, $quotes))->toBe(['standard', 'express']);
});

it('CHK-4 signs PayHere requests with the merchant from config/payments.php', function (): void {
    config([
        'payments.payhere.merchant_id' => '1211149',
        'payments.payhere.merchant_secret' => 'TestSecret123',
    ]);
    app()->forgetInstance(PayHereSignature::class);

    $hash = app(PayHereSignature::class)->forCheckout('LF-1048', Money::lkr(24_950), 'LKR');

    expect($hash)->toBe('A01E39D92725560D1F6050C07F49345D');
});

it('CHK-4 offers card and cash on delivery', function (): void {
    expect(array_keys(config('payments.methods')))->toBe(['card', 'cash_on_delivery']);
});

it('refuses to mass assign a price', function (): void {
    new ShippingRate(['method' => 'standard', 'price_lkr' => 1]);
})->throws(MassAssignmentException::class);
