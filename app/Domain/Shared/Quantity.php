<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use InvalidArgumentException;

/**
 * How many of one item: a whole number of at least one.
 */
final readonly class Quantity
{
    private function __construct(public int $value) {}

    public static function of(int $value): self
    {
        if ($value < 1) {
            throw new InvalidArgumentException('A quantity must be at least 1.');
        }

        return new self($value);
    }

    public function plus(self $other): self
    {
        return new self($this->value + $other->value);
    }

    /** The smaller of this quantity and the stock left (BAG merge, DESIGN section 5). */
    public function capAt(int $stock): self
    {
        return self::of(min($this->value, $stock));
    }
}
