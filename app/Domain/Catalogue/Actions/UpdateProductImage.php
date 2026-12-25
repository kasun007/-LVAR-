<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Domain\Catalogue\Enums\ImageView;
use App\Models\ProductImage;

/** Marks an image front, back or detail, its colour, and its description (ADM-2). */
final class UpdateProductImage
{
    public function handle(ProductImage $image, ImageView $view, ?int $colourId, string $alt): ProductImage
    {
        $image->update(['view' => $view, 'colour_id' => $colourId, 'alt' => $alt]);

        return $image;
    }
}
