<?php

declare(strict_types=1);

use App\Domain\Bag\Data\Shopper;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Domain\Orders\Actions\CancelUnpaidOrders;
use App\Domain\Orders\Actions\PlaceOrder;
use App\Domain\Orders\Actions\TransitionOrder;
use App\Domain\Orders\Data\PlaceOrderData;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Exceptions\BagIsEmpty;
use App\Domain\Orders\Exceptions\BagNoLongerAvailable;
use App\Domain\Orders\Exceptions\InvalidDeliveryAddress;
use App\Domain\Orders\Exceptions\InvalidTransition;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Gateways\PayHere\PayHereSignature;
use App\Domain\Payments\PaymentManager;
use App\Domain\Shared\PhoneNumber;
use App\Domain\Shipping\Exceptions\ShippingUnavailable;
use App\Http\Middleware\IdentifyShopper;
use App\Mail\OrderConfirmation;
use App\Mail\PaymentAttention;
use App\Models\Bag;
use App\Models\BagItem;
use App\Models\City;
use App\Models\Colour;
use App\Models\District;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

const SHOPPER = 'checkout-guest-0000000000000000000000000';
const MERCHANT = '1211149';
const SECRET = 'TestSecret123';

beforeEach(function (): void {
    Mail::fake();
    config([
        'payments.payhere.merchant_id' => MERCHANT,
        'payments.payhere.merchant_secret' => SECRET,
    ]);
    app()->forgetInstance(PayHereSignature::class);
    app()->forgetInstance(PaymentManager::class);

    $this->colombo = District::query()->create(['name' => 'Colombo', 'province' => 'Western']);
    $this->kandy = District::query()->create(['name' => 'Kandy', 'province' => 'Central']);
    $this->colombo3 = City::query()->create(['district_id' => $this->colombo->id, 'name' => 'Colombo 03', 'postal_code' => '00300']);
    $this->kandyCity = City::query()->create(['district_id' => $this->kandy->id, 'name' => 'Kandy', 'postal_code' => '20000']);

    foreach ([[$this->colombo, 'standard', 450, 2, 4], [$this->colombo, 'express', 950, 1, 1], [$this->kandy, 'standard', 450, 2, 4]] as [$district, $method, $price, $min, $max]) {
        (new ShippingRate)->forceFill(['district_id' => $district->id, 'method' => $method, 'price_lkr' => $price, 'min_days' => $min, 'max_days' => $max])->save();
    }
});

function variantInStock(int $stock = 5, int $price = 24_500, string $name = 'Bias slip dress'): ProductVariant
{
    $product = Product::factory()->published()->priced($price)->create(['name' => $name]);

    return ProductVariant::factory()->for($product)->for(Colour::factory()->create())->size(Size::S)->withStock($stock)->create();
}

/** @param  array<int, int>  $lines  variant id => quantity */
function bagFor(Shopper $shopper, array $lines): Bag
{
    $bag = $shopper->isGuest()
        ? Bag::query()->firstOrCreate(['guest_token' => $shopper->guestToken])
        : Bag::query()->firstOrCreate(['user_id' => $shopper->userId]);

    foreach ($lines as $variantId => $quantity) {
        BagItem::query()->updateOrCreate(['bag_id' => $bag->id, 'product_variant_id' => $variantId], ['quantity' => $quantity]);
    }

    return $bag;
}

/** @param  array<string, mixed>  $overrides */
function orderData(Shopper $shopper, array $overrides = []): PlaceOrderData
{
    $defaults = [
        'checkoutKey' => (string) Str::uuid(),
        'shopper' => $shopper,
        'name' => 'Nethmi Perera',
        'email' => 'nethmi@example.com',
        'phone' => PhoneNumber::parse('077 123 4567'),
        'line1' => '12 Galle Road',
        'line2' => null,
        'districtId' => test()->colombo->id,
        'cityId' => test()->colombo3->id,
        'shippingMethod' => 'standard',
        'paymentMethod' => 'cash_on_delivery',
        'expectedTotal' => null,
    ];

    return new PlaceOrderData(...[...$defaults, ...$overrides]);
}

/** @param  array<string, mixed>  $overrides */
function checkoutForm(array $overrides = []): array
{
    return [
        'checkout_key' => (string) Str::uuid(),
        'name' => 'Nethmi Perera',
        'email' => 'nethmi@example.com',
        'phone' => '077 123 4567',
        'line_1' => '12 Galle Road',
        'line_2' => '',
        'district_id' => test()->colombo->id,
        'city_id' => test()->colombo3->id,
        'shipping_method' => 'standard',
        'payment_method' => 'cash_on_delivery',
        ...$overrides,
    ];
}

/**
 * A PayHere notification signed the way PayHere signs it.
 *
 * @return array<string, string>
 */
function signedNotification(Order $order, string $status = '2', ?string $amount = null): array
{
    $amount ??= number_format($order->total_lkr, 2, '.', '');
    $fields = [
        'merchant_id' => MERCHANT,
        'order_id' => $order->number,
        'payment_id' => '320025071278',
        'payhere_amount' => $amount,
        'payhere_currency' => 'LKR',
        'status_code' => $status,
        'method' => 'VISA',
        'card_holder_name' => 'N Perera',
        'card_no' => '************1292',
        'card_expiry' => '12/28',
    ];
    $fields['md5sig'] = strtoupper(md5(MERCHANT.$fields['order_id'].$fields['payhere_amount'].$fields['payhere_currency'].$fields['status_code'].strtoupper(md5(SECRET))));

    return $fields;
}

function guest(): Shopper
{
    return Shopper::guest(SHOPPER);
}

function asCheckoutGuest(): Tests\TestCase
{
    return test()->withCookie(IdentifyShopper::COOKIE, SHOPPER);
}

// ---------------------------------------------------------------- PlaceOrder

it('CHK-4 places a cash on delivery order with prices from the database', function (): void {
    $dress = variantInStock(price: 24_500);
    $trousers = variantInStock(price: 18_900, name: 'Wide trousers');
    bagFor(guest(), [$dress->id => 1, $trousers->id => 2]);

    $order = app(PlaceOrder::class)->handle(orderData(guest()));

    expect($order->status)->toBe(OrderStatus::Placed)
        ->and($order->subtotal_lkr)->toBe(62_300)
        ->and($order->shipping_lkr)->toBe(450)
        ->and($order->total_lkr)->toBe(62_750)
        ->and($order->number)->toStartWith('LF-')
        ->and($order->phone)->toBe('+94771234567')
        ->and($order->district)->toBe('Colombo')
        ->and($order->city)->toBe('Colombo 03')
        ->and($order->items()->count())->toBe(2)
        ->and($order->payment()->first()?->status)->toBe(PaymentStatus::Pending)
        ->and($order->events()->sole()->to_status)->toBe(OrderStatus::Placed);
});

it('ADM-6 reduces stock and empties the bag', function (): void {
    $variant = variantInStock(stock: 5);
    $bag = bagFor(guest(), [$variant->id => 2]);

    app(PlaceOrder::class)->handle(orderData(guest()));

    expect($variant->fresh()?->stock)->toBe(3)
        ->and($bag->items()->count())->toBe(0)
        ->and($variant->product->fresh()?->sold_count)->toBe(2);
});

it('starts a card order as payment pending', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));

    expect($order->status)->toBe(OrderStatus::PaymentPending)
        ->and($order->placed_at)->toBeNull()
        ->and($order->payment()->first()?->gateway)->toBe('payhere');
});

it('CHK-3 charges express delivery where it exists', function (): void {
    bagFor(guest(), [variantInStock(price: 10_000)->id => 1]);

    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['shippingMethod' => 'express']));

    expect($order->shipping_lkr)->toBe(950)->and($order->total_lkr)->toBe(10_950);
});

it('refuses express delivery outside Colombo', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    app(PlaceOrder::class)->handle(orderData(guest(), [
        'districtId' => $this->kandy->id,
        'cityId' => $this->kandyCity->id,
        'shippingMethod' => 'express',
    ]));
})->throws(ShippingUnavailable::class);

it('refuses an empty bag', function (): void {
    app(PlaceOrder::class)->handle(orderData(guest()));
})->throws(BagIsEmpty::class);

it('refuses a city outside the chosen district', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    app(PlaceOrder::class)->handle(orderData(guest(), ['cityId' => $this->kandyCity->id]));
})->throws(InvalidDeliveryAddress::class);

it('sells the last item once: the first order succeeds, the second is refused and stock ends at 0', function (): void {
    $variant = variantInStock(stock: 1);
    $other = Shopper::guest('second-guest-0000000000000000000000000000');
    bagFor(guest(), [$variant->id => 1]);
    bagFor($other, [$variant->id => 1]);

    $first = app(PlaceOrder::class)->handle(orderData(guest()));

    expect(fn () => app(PlaceOrder::class)->handle(orderData($other)))
        ->toThrow(BagNoLongerAvailable::class);
    expect($first->exists)->toBeTrue()
        ->and($variant->fresh()?->stock)->toBe(0)
        ->and(Order::query()->count())->toBe(1);
});

it('names the pieces that are no longer available', function (): void {
    $gone = variantInStock(name: 'Linen culottes');
    bagFor(guest(), [$gone->id => 1]);
    $gone->product->forceFill(['status' => ProductStatus::Archived])->save();

    expect(fn () => app(PlaceOrder::class)->handle(orderData(guest())))
        ->toThrow(BagNoLongerAvailable::class, 'Linen culottes');
});

it('ignores a total sent by the browser: prices come from the database', function (): void {
    bagFor(guest(), [variantInStock(price: 24_500)->id => 1]);

    asCheckoutGuest()
        ->post(route('checkout.store'), checkoutForm(['total' => 1, 'subtotal_lkr' => 1, 'price' => 1]))
        ->assertRedirect();

    expect(Order::query()->sole()->total_lkr)->toBe(24_950);
});

it('stops and shows the new total when the price changed since the shopper saw it', function (): void {
    $variant = variantInStock(price: 24_500);
    bagFor(guest(), [$variant->id => 1]);
    $variant->product->forceFill(['price_lkr' => 26_000])->save();

    asCheckoutGuest()
        ->post(route('checkout.store'), checkoutForm(['expected_total' => 24_950]))
        ->assertSessionHasErrors(['total' => 'The total has changed to LKR 26,450. Check your order and place it again to accept the new total.']);

    expect(Order::query()->count())->toBe(0)
        ->and($variant->fresh()?->stock)->toBe(5);
});

it('makes one order from two presses with the same checkout key', function (): void {
    $variant = variantInStock(stock: 5);
    bagFor(guest(), [$variant->id => 1]);
    $key = (string) Str::uuid();

    $first = app(PlaceOrder::class)->handle(orderData(guest(), ['checkoutKey' => $key]));
    $second = app(PlaceOrder::class)->handle(orderData(guest(), ['checkoutKey' => $key]));

    expect($second->id)->toBe($first->id)
        ->and(Order::query()->count())->toBe(1)
        ->and($variant->fresh()?->stock)->toBe(4);
});

it('leaves no order and unchanged stock when creating the items fails halfway', function (): void {
    $variant = variantInStock(stock: 5);
    bagFor(guest(), [$variant->id => 2]);
    OrderItem::creating(fn () => throw new RuntimeException('Disk full'));

    expect(fn () => app(PlaceOrder::class)->handle(orderData(guest())))->toThrow(RuntimeException::class);

    expect(Order::query()->count())->toBe(0)
        ->and(Payment::query()->count())->toBe(0)
        ->and($variant->fresh()?->stock)->toBe(5)
        ->and(BagItem::query()->count())->toBe(1);
});

it('locks the stock row, so a second checkout waits instead of overselling', function (): void {
    // A second, real database connection holds the lock, as another
    // shopper's checkout would. Every row is created and committed through
    // it, so the test's own transaction holds no lock on the variant until
    // PlaceOrder asks for one.
    config(['database.connections.lock_probe' => config('database.connections.pgsql')]);
    $probe = DB::connection('lock_probe');
    $now = now();
    $suffix = Str::lower(Str::random(8));

    $categoryId = $probe->table('categories')->insertGetId(['name' => 'Lock test', 'slug' => "lock-{$suffix}", 'position' => 0, 'is_visible' => true, 'created_at' => $now, 'updated_at' => $now]);
    $productId = $probe->table('products')->insertGetId(['category_id' => $categoryId, 'name' => 'Lock test dress', 'slug' => "lock-{$suffix}", 'description' => 'x', 'price_lkr' => 1000, 'status' => 'published', 'published_at' => $now->subDay(), 'created_at' => $now, 'updated_at' => $now]);
    $colourId = $probe->table('colours')->insertGetId(['name' => "Lock {$suffix}", 'hex' => '#000000', 'created_at' => $now, 'updated_at' => $now]);
    $variantId = $probe->table('product_variants')->insertGetId(['product_id' => $productId, 'colour_id' => $colourId, 'size' => 'M', 'sku' => "LOCK-{$suffix}", 'stock' => 1, 'created_at' => $now, 'updated_at' => $now]);
    $bagId = $probe->table('bags')->insertGetId(['guest_token' => SHOPPER, 'created_at' => $now, 'updated_at' => $now]);
    $probe->table('bag_items')->insert(['bag_id' => $bagId, 'product_variant_id' => $variantId, 'quantity' => 1, 'created_at' => $now, 'updated_at' => $now]);

    try {
        DB::statement("SET LOCAL lock_timeout = '300ms'");

        $probe->beginTransaction();
        $probe->statement("SET LOCAL lock_timeout = '2s'");
        $probe->table('product_variants')->where('id', $variantId)->lockForUpdate()->first();

        // It must wait at the locking read, before checking stock. Without
        // the lock it would read stale stock and only block later, at the
        // update, after deciding to sell.
        expect(fn () => app(PlaceOrder::class)->handle(orderData(guest())))
            ->toThrow(QueryException::class, 'for update');
    } finally {
        $probe->rollBack();
        $probe->table('bag_items')->where('bag_id', $bagId)->delete();
        $probe->table('bags')->where('id', $bagId)->delete();
        $probe->table('product_variants')->where('id', $variantId)->delete();
        $probe->table('products')->where('id', $productId)->delete();
        $probe->table('colours')->where('id', $colourId)->delete();
        $probe->table('categories')->where('id', $categoryId)->delete();
        $probe->disconnect();
    }
});

it('keeps past orders unchanged when a product’s name or price is edited', function (): void {
    $variant = variantInStock(price: 24_500, name: 'Bias slip dress');
    bagFor(guest(), [$variant->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest()));

    $variant->product->forceFill(['name' => 'Renamed dress', 'price_lkr' => 30_000])->save();

    expect($order->items()->sole())
        ->name->toBe('Bias slip dress')
        ->unit_price_lkr->toBe(24_500)
        ->and($order->fresh()?->total_lkr)->toBe(24_950);
});

it('CHK-8 emails the confirmation for cash on delivery', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    $order = app(PlaceOrder::class)->handle(orderData(guest()));

    Mail::assertQueued(OrderConfirmation::class, fn (OrderConfirmation $mail): bool => $mail->order->is($order) && $mail->hasTo('nethmi@example.com'));
});

it('CHK-8 waits for payment before emailing a card order’s confirmation', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));

    Mail::assertNothingQueued();
});

it('CHK-8 puts the order number, items, total and address in the email', function (): void {
    bagFor(guest(), [variantInStock(price: 24_500, name: 'Bias slip dress')->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest()));

    $html = (new OrderConfirmation($order))->render();

    expect($html)->toContain($order->number)
        ->toContain('Bias slip dress')
        ->toContain('LKR 24,950')
        ->toContain('12 Galle Road')
        ->toContain('Colombo 03');
});

// ---------------------------------------------------------------- Checkout page

it('CHK-2 lists every district with its cities and delivery prices', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    asCheckoutGuest()->get(route('checkout.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('checkout/index')
            ->has('districts', 2)
            ->where('districts.0.name', 'Colombo')
            ->where('districts.0.cities.0.name', 'Colombo 03')
            ->where('districts.0.shipping', fn ($options) => collect($options)->pluck('priceFormatted')->all() === ['LKR 450', 'LKR 950'])
            ->where('districts.1.shipping', fn ($options) => collect($options)->pluck('method')->all() === ['standard'])
            ->has('checkoutKey')
            ->where('paymentMethods', fn ($methods) => collect($methods)->pluck('code')->all() === ['card', 'cash_on_delivery']));
});

it('sends an empty bag back to the bag page', function (): void {
    asCheckoutGuest()->get(route('checkout.show'))->assertRedirect(route('bag.show'));
});

it('CHK-7 lets a guest check out when guest checkout is on, and sends them to sign in when it is off', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    asCheckoutGuest()->get(route('checkout.show'))->assertOk();

    config(['store.guest_checkout' => false]);
    asCheckoutGuest()->get(route('checkout.show'))->assertRedirect(route('login'));
});

it('CHK-1 explains each mistake beside its field', function (array $overrides, string $field, string $message): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    asCheckoutGuest()
        ->post(route('checkout.store'), checkoutForm($overrides))
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'no name' => [['name' => ''], 'name', 'Enter your full name.'],
    'bad email' => [['email' => 'nethmi'], 'email', 'Enter an email address like name@example.com.'],
    'short phone' => [['phone' => '077 123'], 'phone', 'Enter a Sri Lankan phone number, such as 077 123 4567.'],
    'no address' => [['line_1' => ''], 'line_1', 'Enter the street address.'],
    'no district' => [['district_id' => ''], 'district_id', 'Choose a district.'],
]);

it('CHK-2 refuses a city that is not in the chosen district', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    asCheckoutGuest()
        ->post(route('checkout.store'), checkoutForm(['city_id' => $this->kandyCity->id]))
        ->assertSessionHasErrors(['city_id' => 'Choose a city in the district you selected.']);
});

it('CHK-4 takes a cash on delivery order straight to its confirmation', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);

    $response = asCheckoutGuest()->post(route('checkout.store'), checkoutForm());

    $response->assertRedirect(Order::query()->sole()->confirmationUrl());
});

it('CHK-6 sends a card order to PayHere with a signed form, never taking card details', function (): void {
    bagFor(guest(), [variantInStock(price: 24_500)->id => 1]);

    $response = asCheckoutGuest()->post(route('checkout.store'), checkoutForm(['payment_method' => 'card']));

    $order = Order::query()->sole();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('checkout/redirect')
        ->where('url', 'https://sandbox.payhere.lk/pay/checkout')
        ->where('fields.order_id', $order->number)
        ->where('fields.amount', '24950.00')
        ->where('fields.currency', 'LKR')
        ->where('fields.merchant_id', MERCHANT)
        ->where('fields.hash', strtoupper(md5(MERCHANT.$order->number.'24950.00LKR'.strtoupper(md5(SECRET)))))
        ->where('fields.notify_url', route('payhere.notify'))
        ->missing('fields.card_no'));
});

it('gives a signed-in customer’s order to their account', function (): void {
    $user = User::factory()->create();
    bagFor(Shopper::user($user->id), [variantInStock()->id => 1]);

    $this->actingAs($user)->post(route('checkout.store'), checkoutForm())->assertRedirect();

    expect(Order::query()->sole()->user_id)->toBe($user->id);
});

// ---------------------------------------------------------------- Confirmation and privacy

it('CHK-8 shows the confirmation with its number, items, total and address', function (): void {
    bagFor(guest(), [variantInStock(name: 'Bias slip dress')->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest()));

    $this->get($order->confirmationUrl())->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('orders/confirmation')
        ->where('order.number', $order->number)
        ->where('order.items.0.name', 'Bias slip dress')
        ->where('order.totalFormatted', 'LKR 24,950')
        ->where('order.address', ['12 Galle Road', 'Colombo 03', 'Colombo'])
        ->missing('order.access_token'));
});

it('never opens an order without its token', function (): void {
    $order = Order::factory()->create();

    $this->get(route('orders.confirmation', ['number' => $order->number, 'token' => 'wrong-token']))->assertNotFound();
});

it('says the payment is being confirmed until the gateway confirms it', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));

    $this->get($order->confirmationUrl())->assertInertia(fn (Assert $page) => $page
        ->where('order.status', 'payment_pending')
        ->where('order.paymentStatus', 'pending'));
});

it('puts the pieces back in the bag when a failed payment is tried again', function (): void {
    $variant = variantInStock(stock: 3);
    bagFor(guest(), [$variant->id => 2]);
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));
    $this->post(route('payhere.notify'), signedNotification($order, '-2'))->assertOk();

    asCheckoutGuest()
        ->post(route('orders.retry', ['number' => $order->number, 'token' => $order->access_token]))
        ->assertRedirect(route('checkout.show'));

    expect($order->fresh()?->status)->toBe(OrderStatus::Cancelled)
        ->and($variant->fresh()?->stock)->toBe(3)
        ->and(Bag::query()->where('guest_token', SHOPPER)->sole()->items()->sole()->quantity)->toBe(2);
});

// ---------------------------------------------------------------- PayHere webhook

it('marks a card order paid from a good PayHere message, and only once', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));

    $this->post(route('payhere.notify'), signedNotification($order))->assertOk();
    $this->post(route('payhere.notify'), signedNotification($order))->assertOk();

    $payment = $order->payment()->firstOrFail();
    expect($order->fresh()?->status)->toBe(OrderStatus::Placed)
        ->and($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->gateway_reference)->toBe('320025071278')
        ->and($payment->verified_at)->not->toBeNull()
        ->and($order->events()->count())->toBe(2);
    Mail::assertQueued(OrderConfirmation::class, 1);
});

it('refuses a PayHere message with a bad signature with 400 and changes nothing', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));

    $this->post(route('payhere.notify'), [...signedNotification($order), 'payhere_amount' => '1.00'])->assertStatus(400);

    expect($order->fresh()?->status)->toBe(OrderStatus::PaymentPending)
        ->and($order->payment()->firstOrFail()->status)->toBe(PaymentStatus::Pending);
});

it('needs no CSRF token for PayHere, since the signature protects it', function (): void {
    $this->post(route('payhere.notify'), ['merchant_id' => MERCHANT])->assertStatus(400);
});

it('marks a payment for review and alerts the admin when money arrives after cancellation', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));
    app(TransitionOrder::class)->handle($order, OrderStatus::Cancelled);

    $this->post(route('payhere.notify'), signedNotification($order))->assertOk();

    expect($order->fresh()?->status)->toBe(OrderStatus::Cancelled)
        ->and($order->payment()->firstOrFail()->status)->toBe(PaymentStatus::NeedsReview);
    Mail::assertQueued(PaymentAttention::class, fn (PaymentAttention $mail): bool => $mail->hasTo('admin@example.com'));
});

it('records a charge-back and alerts the admin without changing the order', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));
    $this->post(route('payhere.notify'), signedNotification($order));

    $this->post(route('payhere.notify'), signedNotification($order, '-3'))->assertOk();

    expect($order->fresh()?->status)->toBe(OrderStatus::Placed)
        ->and($order->payment()->firstOrFail()->status)->toBe(PaymentStatus::ChargedBack);
    Mail::assertQueued(PaymentAttention::class);
});

it('marks a mismatched amount for review rather than paid', function (): void {
    bagFor(guest(), [variantInStock(price: 24_500)->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));

    $this->post(route('payhere.notify'), signedNotification($order, amount: '100.00'))->assertOk();

    expect($order->fresh()?->status)->toBe(OrderStatus::PaymentPending)
        ->and($order->payment()->firstOrFail()->status)->toBe(PaymentStatus::NeedsReview);
});

it('never saves card fields from a PayHere message', function (): void {
    bagFor(guest(), [variantInStock()->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));

    $this->post(route('payhere.notify'), signedNotification($order));

    $stored = (string) DB::table('payments')->where('order_id', $order->id)->value('raw_payload');
    expect($stored)->not->toContain('card_no')
        ->not->toContain('1292')
        ->not->toContain('N Perera')
        ->toContain('320025071278');
});

it('answers 400 to a genuine message about an order the store does not have', function (): void {
    $ghost = Order::factory()->make(['number' => 'LF-404404', 'total_lkr' => 1000]);

    $this->post(route('payhere.notify'), signedNotification($ghost))->assertStatus(400);
});

// ---------------------------------------------------------------- Unpaid orders and status changes

it('cancels card orders unpaid at 31 minutes, leaves them at 29, and returns stock once', function (): void {
    $variant = variantInStock(stock: 3);
    bagFor(guest(), [$variant->id => 2]);
    $this->travelTo(now()->startOfMinute());
    $order = app(PlaceOrder::class)->handle(orderData(guest(), ['paymentMethod' => 'card']));
    expect($variant->fresh()?->stock)->toBe(1);

    $this->travel(29)->minutes();
    expect(app(CancelUnpaidOrders::class)->handle())->toBe(0)
        ->and($order->fresh()?->status)->toBe(OrderStatus::PaymentPending);

    $this->travel(2)->minutes();
    expect(app(CancelUnpaidOrders::class)->handle())->toBe(1)
        ->and($order->fresh()?->status)->toBe(OrderStatus::Cancelled)
        ->and($order->payment()->firstOrFail()->status)->toBe(PaymentStatus::Cancelled)
        ->and($variant->fresh()?->stock)->toBe(3);

    expect(app(CancelUnpaidOrders::class)->handle())->toBe(0)
        ->and($variant->fresh()?->stock)->toBe(3);
});

it('runs the unpaid-order check every five minutes', function (): void {
    $this->artisan('orders:cancel-unpaid')->expectsOutput('Cancelled 0 unpaid orders.')->assertSuccessful();

    $events = collect(app(Schedule::class)->events());
    expect($events->contains(fn ($event) => str_contains((string) $event->command, 'orders:cancel-unpaid') && $event->expression === '*/5 * * * *'))->toBeTrue();
});

it('ADM-8 refuses a status change the state machine does not allow', function (): void {
    $order = Order::factory()->status(OrderStatus::Delivered)->create();

    app(TransitionOrder::class)->handle($order, OrderStatus::Packed);
})->throws(InvalidTransition::class);

it('ADM-8 records every status change with who made it', function (): void {
    $admin = User::factory()->create();
    $order = Order::factory()->status(OrderStatus::Placed)->create();

    app(TransitionOrder::class)->handle($order, OrderStatus::Confirmed, $admin->id, 'Called the customer');

    expect(OrderEvent::query()->where('order_id', $order->id)->sole())
        ->from_status->toBe(OrderStatus::Placed)
        ->to_status->toBe(OrderStatus::Confirmed)
        ->user_id->toBe($admin->id)
        ->note->toBe('Called the customer');
});

it('returns stock on a return only when the admin asks', function (bool $restock, int $expected): void {
    $variant = variantInStock(stock: 2);
    bagFor(guest(), [$variant->id => 1]);
    $order = app(PlaceOrder::class)->handle(orderData(guest()));
    $order->forceFill(['status' => OrderStatus::Delivered])->save();

    app(TransitionOrder::class)->handle($order, OrderStatus::Returned, restock: $restock);

    expect($variant->fresh()?->stock)->toBe($expected);
})->with([[true, 2], [false, 1]]);

it('never lets status history be edited or deleted', function (): void {
    $order = Order::factory()->create();
    $event = (new OrderEvent)->forceFill(['order_id' => $order->id, 'to_status' => OrderStatus::Placed]);
    $event->save();

    expect(fn () => DB::table('order_events')->where('id', $event->id)->update(['note' => 'changed']))
        ->toThrow(QueryException::class, 'never changed or deleted');
});
