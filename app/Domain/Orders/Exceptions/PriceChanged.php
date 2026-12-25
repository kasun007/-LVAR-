<?php

declare(strict_types=1);

namespace App\Domain\Orders\Exceptions;

use App\Domain\Shared\Money;
use DomainException;

/** The total changed since the shopper saw it. Nothing was charged. */
final class PriceChanged extends DomainException
{
    public function __construct(public readonly Money $newTotal)
    {
        parent::__construct("The total has changed to {$newTotal->format()}. Check your order and place it again to accept the new total.");
    }
}
