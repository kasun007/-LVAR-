<?php

declare(strict_types=1);

namespace App\Domain\Bag\Data;

use App\Models\BagItem;

/**
 * What happened when a line was added or changed. When fewer were available
 * than asked for, the line holds what there is and `capped` says so, so the
 * shopper can be told (DESIGN section 8).
 */
final readonly class BagChange
{
    public function __construct(
        public BagItem $item,
        public int $requested,
        public bool $capped,
    ) {}
}
