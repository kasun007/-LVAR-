<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Colour;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Colour> */
class ColourFactory extends Factory
{
    public function definition(): array
    {
        return [
            // safeColorName() has only a few names, so a number keeps each unique.
            'name' => Str::title(fake()->safeColorName()).' '.fake()->unique()->numberBetween(1, 999_999),
            'hex' => fake()->hexColor(),
        ];
    }
}
