<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Enums;

/** The label an admin sets on a product card (CAT-2). */
enum ProductLabel: string
{
    case NewArrival = 'new';
    case Bestseller = 'bestseller';

    public function label(): string
    {
        return match ($this) {
            self::NewArrival => 'New arrival',
            self::Bestseller => 'Bestseller',
        };
    }
}
