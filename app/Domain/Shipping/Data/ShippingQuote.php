<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Data;

use App\Domain\Shared\Money;

final readonly class ShippingQuote
{
    public function __construct(
        public string $method,
        public string $label,
        public Money $price,
        public int $minDays,
        public int $maxDays,
    ) {}

    /** "2 to 4 working days" or "Next working day" (PDP-6, CHK-3). */
    public function estimate(): string
    {
        if ($this->maxDays <= 1) {
            return 'Next working day';
        }

        if ($this->minDays === $this->maxDays) {
            return "{$this->maxDays} working days";
        }

        return "{$this->minDays} to {$this->maxDays} working days";
    }
}
