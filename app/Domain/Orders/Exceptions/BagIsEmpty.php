<?php

declare(strict_types=1);

namespace App\Domain\Orders\Exceptions;

use DomainException;

final class BagIsEmpty extends DomainException
{
    public static function make(): self
    {
        return new self('Your bag is empty. Add a piece before checking out.');
    }
}
