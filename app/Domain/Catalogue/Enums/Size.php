<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Enums;

/**
 * Garments come in XS to XL (PDP-3). Accessories use One size until the
 * client says otherwise (REQUIREMENTS section 9).
 */
enum Size: string
{
    case XS = 'XS';
    case S = 'S';
    case M = 'M';
    case L = 'L';
    case XL = 'XL';
    case OneSize = 'One size';

    /** @return list<self> */
    public static function clothing(): array
    {
        return [self::XS, self::S, self::M, self::L, self::XL];
    }

    /** Smallest first, for sorting variants the way shoppers expect. */
    public function position(): int
    {
        return match ($this) {
            self::XS => 1,
            self::S => 2,
            self::M => 3,
            self::L => 4,
            self::XL => 5,
            self::OneSize => 6,
        };
    }

    /** For SKUs: "ONE" rather than a space. */
    public function code(): string
    {
        return $this === self::OneSize ? 'ONE' : $this->value;
    }
}
