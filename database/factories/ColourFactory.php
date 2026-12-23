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
            'name' => Str::title(fake()->unique()->safeColorName()).' '.fake()->unique()->numberBetween(1, 99_999),
            'hex' => fake()->hexColor(),
        ];
    }
}
