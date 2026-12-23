<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Enums;

/**
 * Only published products appear in the store. A product that has been sold
 * is archived and never removed (DESIGN section 4).
 */
enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Archived => 'Archived',
        };
    }

    public function isVisibleInStore(): bool
    {
        return $this === self::Published;
    }
}
