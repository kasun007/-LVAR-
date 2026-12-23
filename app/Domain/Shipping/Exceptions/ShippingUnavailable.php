<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Exceptions;

use DomainException;

final class ShippingUnavailable extends DomainException
{
    public static function for(string $method, string $district): self
    {
        return new self("We can't deliver by {$method} to {$district}. Choose another delivery method.");
    }
}
