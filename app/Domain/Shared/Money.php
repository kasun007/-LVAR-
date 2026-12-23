<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use InvalidArgumentException;

/**
 * An amount in whole Sri Lankan rupees. Never a float, never negative.
 */
final readonly class Money
{
    private function __construct(public int $rupees) {}

    public static function lkr(int $rupees): self
    {
        if ($rupees < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }

        return new self($rupees);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function plus(self $other): self
    {
        return self::lkr($this->rupees + $other->rupees);
    }

    public function times(int $quantity): self
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Cannot multiply money by a negative quantity.');
        }

        return self::lkr($this->rupees * $quantity);
    }

    public function equals(self $other): bool
    {
        return $this->rupees === $other->rupees;
    }

    /** "LKR 24,500", the same as formatLKR() in resources/js/lib/money.ts. */
    public function format(): string
    {
        return 'LKR '.number_format($this->rupees);
    }

    /** "24500.00": two decimals and no commas, as payment gateways expect. */
    public function toDecimalString(): string
    {
        return number_format($this->rupees, 2, '.', '');
    }
}
