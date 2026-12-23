<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        /** @var string $words words() returns a string when asked for text. */
        $words = fake()->unique()->words(2, true);
        $name = Str::title($words);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'position' => fake()->numberBetween(0, 20),
            'is_visible' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['is_visible' => false]);
    }
}
