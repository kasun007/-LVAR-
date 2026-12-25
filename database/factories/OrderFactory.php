<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Orders\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Orders made directly, for admin and account tests. Checkout tests place
 * real orders through PlaceOrder instead.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(20, 200) * 100;

        return [
            'number' => 'LF-'.fake()->unique()->numberBetween(100_000, 999_999),
            'checkout_key' => (string) Str::uuid(),
            'user_id' => null,
            'access_token' => Str::random(40),
            'status' => OrderStatus::Placed,
            'email' => fake()->safeEmail(),
            'phone' => '+94771234567',
            'name' => 'Sample customer',
            'line_1' => '12 Galle Road',
            'line_2' => null,
            'district' => 'Colombo',
            'city' => 'Colombo 03',
            'shipping_method' => 'standard',
            'subtotal_lkr' => $subtotal,
            'shipping_lkr' => 450,
            'total_lkr' => $subtotal + 450,
            'payment_method' => 'cash_on_delivery',
            'placed_at' => now(),
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
