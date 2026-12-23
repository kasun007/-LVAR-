<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogue\Enums\Size;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ProductVariant> */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'colour_id' => Colour::factory(),
            'size' => Size::M,
            'sku' => 'LF-'.Str::upper(Str::random(10)),
            'stock' => 5,
        ];
    }

    public function size(Size $size): static
    {
        return $this->state(['size' => $size]);
    }

    public function withStock(int $stock): static
    {
        return $this->state(['stock' => $stock]);
    }

    public function soldOut(): static
    {
        return $this->withStock(0);
    }
}
