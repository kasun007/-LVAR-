<?php

declare(strict_types=1);

namespace App\Domain\Orders\Data;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Shared\PhoneNumber;

/**
 * What the shopper entered at checkout. Prices are not here: PlaceOrder
 * reads them from the database. $expectedTotal is only compared, never
 * charged (DESIGN section 5).
 */
final readonly class PlaceOrderData
{
    public function __construct(
        public string $checkoutKey,
        public Shopper $shopper,
        public string $name,
        public string $email,
        public PhoneNumber $phone,
        public string $line1,
        public ?string $line2,
        public int $districtId,
        public int $cityId,
        public string $shippingMethod,
        public string $paymentMethod,
        public ?int $expectedTotal,
    ) {}
}
