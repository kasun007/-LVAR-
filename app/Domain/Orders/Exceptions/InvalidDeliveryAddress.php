<?php

declare(strict_types=1);

namespace App\Domain\Orders\Exceptions;

use DomainException;

final class InvalidDeliveryAddress extends DomainException
{
    public static function cityNotInDistrict(): self
    {
        return new self('Choose a city in the district you selected.');
    }
}
