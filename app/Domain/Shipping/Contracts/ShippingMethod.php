<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Contracts;

use App\Domain\Shared\Money;
use App\Domain\Shipping\Data\ShippingQuote;
use App\Models\District;

/**
 * A way of delivering an order (Strategy, DESIGN section 3). Add one by
 * writing a class and listing it in DomainServiceProvider; checkout
 * does not change.
 */
interface ShippingMethod
{
    public function code(): string;

    public function label(): string;

    public function supports(District $district): bool;

    /** @throws \App\Domain\Shipping\Exceptions\ShippingUnavailable */
    public function quote(District $district, Money $subtotal): ShippingQuote;
}
