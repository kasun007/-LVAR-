<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Enums;

/**
 * The orders a shopper can sort products by (CAT-7). The value is what
 * appears in the address: /clothing?sort=price-low-high.
 */
enum ProductSort: string
{
    case Featured = 'featured';
    case Newest = 'newest';
    case PriceLowHigh = 'price-low-high';
    case PriceHighLow = 'price-high-low';
    case Bestselling = 'bestselling';

    public function label(): string
    {
        return match ($this) {
            self::Featured => 'Featured',
            self::Newest => 'Newest',
            self::PriceLowHigh => 'Price: low to high',
            self::PriceHighLow => 'Price: high to low',
            self::Bestselling => 'Bestselling',
        };
    }
}
