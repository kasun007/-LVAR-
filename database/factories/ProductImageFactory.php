<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogue\Enums\ImageView;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ProductImage> */
class ProductImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'colour_id' => null,
            'path' => 'products/'.Str::lower((string) Str::ulid()).'/original.jpg',
            'view' => ImageView::Front,
            'alt' => fake()->sentence(4),
            'position' => 0,
            'width' => 1600,
            'height' => 2133,
        ];
    }

    public function view(ImageView $view): static
    {
        return $this->state(['view' => $view]);
    }
}
