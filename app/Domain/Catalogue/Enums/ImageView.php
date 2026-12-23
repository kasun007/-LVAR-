<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Enums;

/** Which part of the garment a photograph shows (PDP-1, ADM-2). */
enum ImageView: string
{
    case Front = 'front';
    case Back = 'back';
    case Detail = 'detail';

    public function label(): string
    {
        return match ($this) {
            self::Front => 'Front',
            self::Back => 'Back',
            self::Detail => 'Detail',
        };
    }
}
