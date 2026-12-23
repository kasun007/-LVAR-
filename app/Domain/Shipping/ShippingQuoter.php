<?php

declare(strict_types=1);

namespace App\Domain\Shipping;

use App\Domain\Shared\Money;
use App\Domain\Shipping\Contracts\ShippingMethod;
use App\Domain\Shipping\Data\ShippingQuote;
use App\Domain\Shipping\Exceptions\ShippingUnavailable;
use App\Models\District;

/**
 * Which delivery methods reach a district, and what each costs (CHK-3).
 */
final readonly class ShippingQuoter
{
    /**
     * @param  list<ShippingMethod>  $methods  in the order shoppers see them
     */
    public function __construct(private array $methods) {}

    /** @return list<ShippingQuote> */
    public function available(District $district, Money $subtotal): array
    {
        $quotes = [];

        foreach ($this->methods as $method) {
            if ($method->supports($district)) {
                $quotes[] = $method->quote($district, $subtotal);
            }
        }

        return $quotes;
    }

    /** @throws ShippingUnavailable */
    public function quote(District $district, string $code, Money $subtotal): ShippingQuote
    {
        foreach ($this->methods as $method) {
            if ($method->code() === $code && $method->supports($district)) {
                return $method->quote($district, $subtotal);
            }
        }

        throw ShippingUnavailable::for($code, $district->name);
    }
}
