<?php

declare(strict_types=1);

namespace App\Domain\Bag\Exceptions;

use DomainException;

/** The product is no longer on sale. */
final class ProductUnavailable extends DomainException
{
    public static function make(): self
    {
        return new self('This piece is no longer available.');
    }
}
