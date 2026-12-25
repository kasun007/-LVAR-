<?php

declare(strict_types=1);

namespace App\Domain\Orders\Actions;

use App\Domain\Bag\Actions\AddToBag;
use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\ShopperBag;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Exceptions\InvalidTransition;
use App\Models\BagItem;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * "Your payment didn't go through. Your bag is saved, so you can try again"
 * (DESIGN section 8). Cancels the unpaid order, which returns its stock,
 * and puts its pieces back in the shopper's bag.
 */
final readonly class RetryPayment
{
    public function __construct(
        private TransitionOrder $transition,
        private ShopperBag $bags,
    ) {}

    public function handle(Order $order, Shopper $shopper): void
    {
        if ($order->status !== OrderStatus::PaymentPending) {
            throw InvalidTransition::between($order->status, OrderStatus::Cancelled);
        }

        DB::transaction(function () use ($order, $shopper): void {
            $this->transition->handle($order, OrderStatus::Cancelled, $shopper->userId, 'Payment did not go through; returned to the bag.');

            $bag = $this->bags->findOrCreate($shopper);

            foreach ($order->items()->whereNotNull('product_variant_id')->get() as $item) {
                $variant = ProductVariant::query()->find($item->product_variant_id);

                if (! $variant instanceof ProductVariant || $variant->stock < 1) {
                    continue;
                }

                $line = BagItem::query()->firstOrNew(['bag_id' => $bag->id, 'product_variant_id' => $variant->id]);
                $line->quantity = min(($line->exists ? $line->quantity : 0) + $item->quantity, $variant->stock, AddToBag::MAX_PER_LINE);
                $line->save();
            }
        });
    }
}
