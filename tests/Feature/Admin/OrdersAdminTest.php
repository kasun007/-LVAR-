<?php

declare(strict_types=1);

use App\Domain\Orders\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
});

it('ADM-7 searches orders by number, name or email', function (string $term): void {
    Order::factory()->create(['number' => 'LF-2001', 'name' => 'Nethmi Perera', 'email' => 'nethmi@example.com']);
    Order::factory()->create(['number' => 'LF-2002', 'name' => 'Amal Silva', 'email' => 'amal@example.com']);

    $this->actingAs($this->admin)->get(route('admin.orders.index', ['search' => $term]))->assertInertia(fn (Assert $page) => $page
        ->where('orders.total', 1)
        ->where('orders.data.0.number', 'LF-2001'));
})->with(['LF-2001', 'nethmi', 'NETHMI@EXAMPLE']);

it('ADM-7 filters orders by status and date', function (): void {
    $this->travelTo(now()->setDate(2026, 12, 20));
    Order::factory()->status(OrderStatus::Shipped)->create(['number' => 'LF-3001', 'created_at' => now()->subDays(2)]);
    Order::factory()->status(OrderStatus::Placed)->create(['number' => 'LF-3002', 'created_at' => now()->subDays(2)]);
    Order::factory()->status(OrderStatus::Shipped)->create(['number' => 'LF-3003', 'created_at' => now()->subDays(20)]);

    $this->actingAs($this->admin)
        ->get(route('admin.orders.index', ['status' => 'shipped', 'from' => '2026-12-15', 'to' => '2026-12-20']))
        ->assertInertia(fn (Assert $page) => $page->where('orders.total', 1)->where('orders.data.0.number', 'LF-3001'));
});

it('ADM-8 moves an order on, and the customer sees it in My Account', function (): void {
    $customer = User::factory()->create();
    $order = Order::factory()->status(OrderStatus::Packed)->create(['user_id' => $customer->id]);

    $this->actingAs($this->admin)
        ->put(route('admin.orders.transition', $order->number), ['status' => 'shipped', 'note' => 'Sent with the courier'])
        ->assertRedirect();

    expect($order->fresh()?->status)->toBe(OrderStatus::Shipped)
        ->and($order->events()->sole()->user_id)->toBe($this->admin->id);

    $this->actingAs($customer)->get(route('account'))->assertInertia(fn (Assert $page) => $page->where('orders.0.statusLabel', 'Shipped'));
    $this->actingAs($customer)->get(route('account.orders.show', $order->number))->assertInertia(fn (Assert $page) => $page->where('order.status', 'shipped'));
});

it('ADM-8 refuses a status change the order cannot make, beside the buttons', function (): void {
    $order = Order::factory()->status(OrderStatus::Delivered)->create();

    $this->actingAs($this->admin)
        ->put(route('admin.orders.transition', $order->number), ['status' => 'packed'])
        ->assertSessionHasErrors(['status' => 'An order that is Delivered cannot become Packed.']);

    expect($order->fresh()?->status)->toBe(OrderStatus::Delivered);
});

it('ADM-8 offers only the next allowed statuses', function (): void {
    $order = Order::factory()->status(OrderStatus::Shipped)->create();

    $this->actingAs($this->admin)->get(route('admin.orders.show', $order->number))->assertInertia(fn (Assert $page) => $page
        ->where('order.next', [['value' => 'delivered', 'label' => 'Delivered'], ['value' => 'returned', 'label' => 'Returned']]));
});

it('ADM-9 reports sales by day, product and category for a period', function (): void {
    $this->travelTo(now()->setDate(2026, 12, 20)->setTime(12, 0));
    $category = Category::factory()->create(['name' => 'Dresses']);
    $variant = ProductVariant::factory()->for(Product::factory()->create(['category_id' => $category->id]))->create();

    $sale = function (string $date, OrderStatus $status, int $price, int $quantity) use ($variant): void {
        $order = Order::factory()->status($status)->create(['subtotal_lkr' => $price * $quantity, 'shipping_lkr' => 0, 'total_lkr' => $price * $quantity, 'placed_at' => $date]);
        (new OrderItem)->forceFill(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'name' => 'Satin wrap dress', 'colour' => 'Blue', 'size' => 'M', 'sku' => 'x', 'unit_price_lkr' => $price, 'quantity' => $quantity])->save();
    };

    $sale('2026-12-18 04:00:00', OrderStatus::Delivered, 10_000, 1);
    $sale('2026-12-18 05:00:00', OrderStatus::Placed, 5_000, 2);
    $sale('2026-12-19 04:00:00', OrderStatus::Cancelled, 99_000, 1);
    $sale('2026-11-01 04:00:00', OrderStatus::Delivered, 77_000, 1);

    $this->actingAs($this->admin)->get(route('admin.reports', ['from' => '2026-12-18', 'to' => '2026-12-19']))->assertInertia(fn (Assert $page) => $page
        ->where('totals.orders', 2)
        ->where('totals.revenue', 'LKR 20,000')
        ->where('days', fn ($days) => collect($days)->pluck('revenue', 'date')->all() === ['2026-12-18' => 20_000, '2026-12-19' => 0])
        ->where('products.0.name', 'Satin wrap dress')
        ->where('products.0.quantity', 3)
        ->where('categories.0.name', 'Dresses')
        ->where('categories.0.revenue', 20_000));
});

it('ADM-9 counts sales on the Sri Lankan day they happened', function (): void {
    $order = Order::factory()->status(OrderStatus::Placed)->create(['subtotal_lkr' => 1000, 'shipping_lkr' => 0, 'total_lkr' => 1000, 'placed_at' => '2026-12-18 20:00:00']);

    // 20:00 UTC on the 18th is 01:30 on the 19th in Colombo.
    $this->actingAs($this->admin)->get(route('admin.reports', ['from' => '2026-12-18', 'to' => '2026-12-19']))->assertInertia(fn (Assert $page) => $page
        ->where('days', fn ($days) => collect($days)->pluck('revenue', 'date')->all() === ['2026-12-18' => 0, '2026-12-19' => 1000]));
    expect($order->exists)->toBeTrue();
});

it('ADM-10 shows a customer’s contact details and past orders', function (): void {
    $customer = User::factory()->create(['name' => 'Nethmi Perera', 'phone' => '+94771234567']);
    Order::factory()->count(2)->create(['user_id' => $customer->id, 'total_lkr' => 5450, 'subtotal_lkr' => 5000, 'shipping_lkr' => 450]);

    $this->actingAs($this->admin)->get(route('admin.customers.show', $customer->id))->assertInertia(fn (Assert $page) => $page
        ->where('customer.name', 'Nethmi Perera')
        ->where('customer.phone', '+94771234567')
        ->where('customer.orders', 2)
        ->where('customer.spent', 'LKR 10,900')
        ->has('orders', 2));
});

it('ADM-10 lists customers but not admins', function (): void {
    User::factory()->create(['name' => 'A customer']);

    $this->actingAs($this->admin)->get(route('admin.customers.index'))->assertInertia(fn (Assert $page) => $page
        ->where('customers.total', 1)
        ->where('customers.data.0.name', 'A customer'));
});

it('shows the overview figures', function (): void {
    Order::factory()->status(OrderStatus::Placed)->create(['placed_at' => now(), 'total_lkr' => 24_950, 'subtotal_lkr' => 24_500, 'shipping_lkr' => 450]);
    Order::factory()->status(OrderStatus::Confirmed)->create(['placed_at' => now()->subDays(3)]);

    $this->actingAs($this->admin)->get(route('admin.overview'))->assertInertia(fn (Assert $page) => $page
        ->where('figures.ordersToPack', 2)
        ->where('figures.salesToday', 'LKR 24,950')
        ->has('recentOrders', 2));
});
