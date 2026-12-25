<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Data;

use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Shared\Money;

/** A product as an admin edits it (ADM-1, ADM-5). */
final readonly class ProductData
{
    /**
     * @param  list<int>  $collectionIds
     */
    public function __construct(
        public string $name,
        public int $categoryId,
        public string $description,
        public ?string $information,
        public ?string $fabric,
        public ?string $care,
        public Money $price,
        public ?ProductLabel $label,
        public ProductStatus $status,
        public bool $featured,
        public array $collectionIds = [],
    ) {}
}
