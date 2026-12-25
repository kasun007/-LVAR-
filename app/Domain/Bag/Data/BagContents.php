<?php

declare(strict_types=1);

namespace App\Domain\Bag\Data;

use App\Domain\Bag\BagCalculator;

/**
 * Everything in a bag, priced now from the database (BAG-2, BAG-3).
 */
final readonly class BagContents
{
    /**
     * @param  list<BagContentsLine>  $lines
     */
    public function __construct(
        public array $lines,
        public BagTotals $totals,
    ) {}

    public static function empty(): self
    {
        return new self([], (new BagCalculator)->calculate([], null));
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** @return list<BagContentsLine> */
    public function availableLines(): array
    {
        return array_values(array_filter($this->lines, fn (BagContentsLine $line): bool => $line->available));
    }
}
