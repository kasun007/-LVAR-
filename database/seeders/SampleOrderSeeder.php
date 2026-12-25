<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Past orders over the last month, in every status, so the admin overview,
 * orders, customers and reports have something to show. Development only.
 * Stock is not reduced: these orders are history, not sales just made.
 */
class SampleOrderSeeder extends Seeder
{
    private const array STATUSES = [
        OrderStatus::Delivered, OrderStatus::Delivered, OrderStatus::Delivered, OrderStatus::Shipped,
        OrderStatus::Packed, OrderStatus::Confirmed, OrderStatus::Placed, OrderStatus::Placed,
        OrderStatus::Cancelled, OrderStatus::PaymentPending, OrderStatus::Returned, OrderStatus::Delivered,
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Sample orders must not be seeded in production.');
        }

        if (Order::query()->exists()) {
            return;
        }

        $variants = ProductVariant::query()->with(['product', 'colour'])->where('stock', '>', 0)->get();
        $customers = User::query()->where('role', 'customer')->get();

        if ($variants->isEmpty() || $customers->isEmpty()) {
            return;
        }

        mt_srand(2026);

        foreach (range(0, 35) as $index) {
            $status = self::STATUSES[$index % count(self::STATUSES)];
            $customer = $customers[$index % $customers->count()];
            $placed = now()->subDays(29 - intdiv($index * 29, 35))->setTime(9 + $index % 10, ($index * 7) % 60);
            $lines = $variants->random(1 + $index % 3);
            $subtotal = 0;

            foreach ($lines as $variant) {
                $subtotal += $variant->product->price_lkr;
            }

            $shipping = $index % 4 === 0 ? 950 : 450;

            $order = new Order;
            $order->forceFill([
                // The same sequence checkout uses, so real orders never collide.
                'number' => 'LF-'.DB::selectOne("select nextval('order_number_seq') as value")->value,
                'checkout_key' => (string) Str::uuid(),
                'user_id' => $index % 5 === 4 ? null : $customer->id,
                'access_token' => Str::random(40),
                'status' => $status,
                'email' => $customer->email,
                'phone' => '+9477'.str_pad((string) (1_000_000 + $index), 7, '0', STR_PAD_LEFT),
                'name' => $customer->name,
                'line_1' => (10 + $index).' Galle Road',
                'line_2' => null,
                'district' => 'Colombo',
                'city' => $index % 2 === 0 ? 'Colombo 03' : 'Dehiwala',
                'shipping_method' => $shipping === 950 ? 'express' : 'standard',
                'subtotal_lkr' => $subtotal,
                'shipping_lkr' => $shipping,
                'total_lkr' => $subtotal + $shipping,
                'payment_method' => $index % 3 === 0 ? 'card' : 'cash_on_delivery',
                'placed_at' => $status === OrderStatus::PaymentPending ? null : $placed,
                'created_at' => $placed,
                'updated_at' => $placed,
            ])->save();

            foreach ($lines as $variant) {
                (new OrderItem)->forceFill([
                    'order_id' => $order->id,
                    'product_variant_id' => $variant->id,
                    'name' => $variant->product->name,
                    'colour' => $variant->colour->name,
                    'size' => $variant->size->value,
                    'sku' => $variant->sku,
                    'unit_price_lkr' => $variant->product->price_lkr,
                    'quantity' => 1,
                    'created_at' => $placed,
                    'updated_at' => $placed,
                ])->save();
            }

            (new Payment)->forceFill([
                'order_id' => $order->id,
                'gateway' => $order->payment_method === 'card' ? 'payhere' : 'cash_on_delivery',
                'amount_lkr' => $order->total_lkr,
                'status' => match (true) {
                    $status === OrderStatus::Cancelled => PaymentStatus::Cancelled,
                    $order->payment_method === 'card' && $status !== OrderStatus::PaymentPending => PaymentStatus::Paid,
                    default => PaymentStatus::Pending,
                },
            ])->save();

            (new OrderEvent)->forceFill([
                'order_id' => $order->id,
                'to_status' => $status,
                'note' => 'Sample order',
                'created_at' => $placed,
                'updated_at' => $placed,
            ])->save();
        }
    }
}
