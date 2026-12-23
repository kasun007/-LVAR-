<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Models\Category;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Build products with named states, for example
 * Product::factory()->published()->soldOut()->create().
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        /** @var string $words words() returns a string when asked for text. */
        $words = fake()->unique()->words(3, true);
        $name = Str::ucfirst($words);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'description' => fake()->sentence(16),
            'information' => fake()->sentence(10),
            'fabric' => '100% linen',
            'care' => 'Machine wash cold. Dry flat.',
            'price_lkr' => fake()->numberBetween(40, 300) * 100,
            'label' => null,
            'status' => ProductStatus::Draft,
            'is_featured' => false,
            'sold_count' => 0,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductStatus::Published,
            'published_at' => now()->subDays(fake()->numberBetween(1, 60)),
        ]);
    }

    public function draft(): static
    {
        return $this->state(['status' => ProductStatus::Draft, 'published_at' => null]);
    }

    public function archived(): static
    {
        return $this->state(['status' => ProductStatus::Archived]);
    }

    public function newArrival(): static
    {
        return $this->state(['label' => ProductLabel::NewArrival]);
    }

    public function bestseller(): static
    {
        return $this->state(['label' => ProductLabel::Bestseller]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }

    public function priced(int $rupees): static
    {
        return $this->state(['price_lkr' => $rupees]);
    }

    /**
     * Give the product one colour in every clothing size, each with this
     * much stock.
     */
    public function inStock(int $stock = 5): static
    {
        return $this->afterCreating(function (Product $product) use ($stock): void {
            $colour = Colour::factory()->create();

            foreach (Size::clothing() as $size) {
                ProductVariant::factory()
                    ->for($product)
                    ->for($colour)
                    ->size($size)
                    ->withStock($stock)
                    ->create();
            }
        });
    }

    /** Every variant has run out. */
    public function soldOut(): static
    {
        return $this->inStock(0);
    }
}
