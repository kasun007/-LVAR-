<?php

declare(strict_types=1);

namespace App\Domain\Bag\Exceptions;

use DomainException;

/** A size has run out, or has fewer left than asked for. */
final class InsufficientStock extends DomainException
{
    public static function soldOut(string $size): self
    {
        return new self("Size {$size} has just sold out. Choose another size.");
    }

    public static function onlyLeft(int $available, string $size): self
    {
        return new self("Only {$available} left in size {$size}. We've updated your bag.");
    }
}
