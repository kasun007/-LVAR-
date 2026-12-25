<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Queries;

/**
 * What to load in advance for each way products are shown, so no page
 * lazy-loads (DESIGN section 5).
 */
final class ProductRelations
{
    /** A product card: images, colours and sizes for quick add. */
    public const array CARD = ['images', 'variants.colour'];

    /** The product page. */
    public const array DETAIL = ['images', 'variants.colour', 'category'];
}
