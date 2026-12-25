<?php

declare(strict_types=1);

namespace App\Domain\Orders\Actions;

use App\Domain\Bag\BagCalculator;
use App\Domain\Bag\Data\BagLine;
use App\Domain\Bag\ShopperBag;
use App\Domain\Orders\Data\PlaceOrderData;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Events\OrderPlaced;
use App\Domain\Orders\Exceptions\BagIsEmpty;
use App\Domain\Orders\Exceptions\BagNoLongerAvailable;
use App\Domain\Orders\Exceptions\InvalidDeliveryAddress;
use App\Domain\Orders\Exceptions\PriceChanged;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\PaymentMethods;
use App\Domain\Shipping\ShippingQuoter;
use App\Models\BagItem;
use App\Models\City;
use App\Models\District;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a bag into an order, all in one transaction (DESIGN section 5):
 *
 * 1. load the bag, refusing an empty one;
 * 2. lock the variants in id order, so two orders cannot block each other;
 * 3. check stock and that each product is still published;
 * 4. price from the database and quote delivery;
 * 5. compare with the total the shopper saw, and stop if it changed;
 * 6. create the order, its lines, a payment and the first event;
 * 7. reduce stock;
 * 8. empty the bag.
 *
 * The same checkout key always returns the same order, so a second press
 * cannot order twice. OrderPlaced is sent once the transaction commits.
 */
final readonly class PlaceOrder
{
    public function __construct(
        private ShopperBag $bags,
        private BagCalculator $calculator,
        private ShippingQuoter $shipping,
        private PaymentMethods $paymentMethods,
    ) {}

    public function handle(PlaceOrderData $data): Order
    {
        $existing = Order::query()->where('checkout_key', $data->checkoutKey)->first();

        if ($existing instanceof Order) {
            return $existing;
        }

        $gateway = $this->paymentMethods->gatewayFor($data->paymentMethod);

        try {
            $order = DB::transaction(fn (): Order => $this->place($data, $gateway));
        } catch (UniqueConstraintViolationException $exception) {
            // A second press reached here at the same moment as the first.
            return Order::query()->where('checkout_key', $data->checkoutKey)->first() ?? throw $exception;
        }

        OrderPlaced::dispatch($order);

        return $order;
    }

    private function place(PlaceOrderData $data, string $gateway): Order
    {
        // 1. The bag.
        $bag = $this->bags->find($data->shopper);
        $items = $bag === null
            ? collect()
            : BagItem::query()->where('bag_id', $bag->id)->orderBy('id')->get();

        if ($items->isEmpty()) {
            throw BagIsEmpty::make();
        }

        // 2. Lock the variants, always in id order.
        $variants = ProductVariant::query()
            ->whereIn('id', $items->pluck('product_variant_id')->sort()->values())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $variants->load(['product' => fn ($query) => $query->withTrashed(), 'colour']);

        // 3. Stock and availability.
        $unavailable = [];

        foreach ($items as $item) {
            $variant = $variants->get($item->product_variant_id);

            if (! $variant instanceof ProductVariant
                || ! $variant->product->status->isVisibleInStore()
                || $variant->product->trashed()
                || $variant->stock < $item->quantity) {
                $unavailable[] = $variant instanceof ProductVariant
                    ? "{$variant->product->name} ({$variant->colour->name}, {$variant->size->value})"
                    : 'A piece in your bag';
            }
        }

        if ($unavailable !== []) {
            throw new BagNoLongerAvailable($unavailable);
        }

        // 4. Prices from the database, and the delivery quote.
        $district = District::query()->with('shippingRates')->findOrFail($data->districtId);
        $city = City::query()->where('district_id', $district->id)->find($data->cityId)
            ?? throw InvalidDeliveryAddress::cityNotInDistrict();

        $lines = array_values($items->map(function (BagItem $item) use ($variants): BagLine {
            /** @var ProductVariant $variant */
            $variant = $variants->get($item->product_variant_id);

            return new BagLine($variant->product->price(), $item->quantity);
        })->all());

        $subtotal = $this->calculator->calculate($lines, null)->subtotal;
        $quote = $this->shipping->quote($district, $data->shippingMethod, $subtotal);
        $totals = $this->calculator->calculate($lines, $quote->price);

        // 5. The total the shopper saw must still be right.
        if ($data->expectedTotal !== null && $data->expectedTotal !== $totals->total->rupees) {
            throw new PriceChanged($totals->total);
        }

        // 6. The order, its lines, its payment and its first event.
        $status = $gateway === PaymentMethods::CASH_ON_DELIVERY ? OrderStatus::Placed : OrderStatus::PaymentPending;

        $order = new Order;
        $order->forceFill([
            'number' => 'LF-'.DB::selectOne("select nextval('order_number_seq') as value")->value,
            'checkout_key' => $data->checkoutKey,
            'user_id' => $data->shopper->userId,
            'access_token' => Str::random(40),
            'status' => $status,
            'email' => $data->email,
            'phone' => $data->phone->e164,
            'name' => $data->name,
            'line_1' => $data->line1,
            'line_2' => $data->line2,
            'district' => $district->name,
            'city' => $city->name,
            'shipping_method' => $quote->method,
            'subtotal_lkr' => $totals->subtotal->rupees,
            'shipping_lkr' => $quote->price->rupees,
            'total_lkr' => $totals->total->rupees,
            'payment_method' => $data->paymentMethod,
            'placed_at' => $status === OrderStatus::Placed ? now() : null,
        ])->save();

        foreach ($items as $item) {
            /** @var ProductVariant $variant */
            $variant = $variants->get($item->product_variant_id);

            (new OrderItem)->forceFill([
                'order_id' => $order->id,
                'product_variant_id' => $variant->id,
                'name' => $variant->product->name,
                'colour' => $variant->colour->name,
                'size' => $variant->size->value,
                'sku' => $variant->sku,
                'unit_price_lkr' => $variant->product->price_lkr,
                'quantity' => $item->quantity,
            ])->save();

            // 7. Reduce stock, inside the same locked transaction.
            $variant->decrement('stock', $item->quantity);
            Product::query()->withTrashed()->whereKey($variant->product_id)->increment('sold_count', $item->quantity);
        }

        (new Payment)->forceFill([
            'order_id' => $order->id,
            'gateway' => $gateway,
            'amount_lkr' => $order->total_lkr,
            'status' => PaymentStatus::Pending,
        ])->save();

        (new OrderEvent)->forceFill([
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => $status,
            'user_id' => $data->shopper->userId,
        ])->save();

        // 8. Empty the bag.
        BagItem::query()->where('bag_id', $bag?->id)->delete();

        return $order;
    }
}
