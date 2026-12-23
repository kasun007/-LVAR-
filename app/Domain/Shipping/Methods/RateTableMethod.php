<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Methods;

use App\Domain\Shared\Money;
use App\Domain\Shipping\Contracts\ShippingMethod;
use App\Domain\Shipping\Data\ShippingQuote;
use App\Domain\Shipping\Exceptions\ShippingUnavailable;
use App\Models\District;
use App\Models\ShippingRate;

/**
 * A method priced from the shipping_rates table. A district is served when
 * it has a row for this method, so "express in Colombo only" is data that
 * an admin can change without a release.
 *
 * Expects the district's shippingRates to be loaded.
 */
abstract class RateTableMethod implements ShippingMethod
{
    public function supports(District $district): bool
    {
        return $this->rateFor($district) instanceof ShippingRate;
    }

    public function quote(District $district, Money $subtotal): ShippingQuote
    {
        $rate = $this->rateFor($district);

        if (! $rate instanceof ShippingRate) {
            throw ShippingUnavailable::for(strtolower($this->label()), $district->name);
        }

        return new ShippingQuote(
            method: $this->code(),
            label: $this->label(),
            price: $rate->price(),
            minDays: $rate->min_days,
            maxDays: $rate->max_days,
        );
    }

    private function rateFor(District $district): ?ShippingRate
    {
        return $district->shippingRates->firstWhere('method', $this->code());
    }
}
