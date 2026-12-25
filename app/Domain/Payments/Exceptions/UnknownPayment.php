<?php

declare(strict_types=1);

namespace App\Domain\Payments\Exceptions;

use DomainException;

/** A genuine message about an order or payment the store does not have. */
final class UnknownPayment extends DomainException
{
    public static function forOrder(string $number): self
    {
        return new self("No payment awaits order {$number}.");
    }
}
