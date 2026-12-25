<?php

declare(strict_types=1);

namespace App\Domain\Orders\Actions;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Events\OrderStatusChanged;
use App\Domain\Orders\Exceptions\InvalidTransition;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * The only way an order changes status (CLAUDE.md). Locks the order, asks
 * the state machine, saves, records who did it, and sends
 * OrderStatusChanged once committed. Cancelling returns the stock;
 * returning does so only when the admin says so.
 */
final class TransitionOrder
{
    public function handle(
        Order $order,
        OrderStatus $to,
        ?int $userId = null,
        ?string $note = null,
        bool $restock = false,
    ): Order {
        [$order, $from] = DB::transaction(function () use ($order, $to, $userId, $note, $restock): array {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $locked->status;

            if (! $from->canBecome($to)) {
                throw InvalidTransition::between($from, $to);
            }

            $locked->forceFill([
                'status' => $to,
                'placed_at' => $to === OrderStatus::Placed ? ($locked->placed_at ?? now()) : $locked->placed_at,
            ])->save();

            (new OrderEvent)->forceFill([
                'order_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $userId,
                'note' => $note,
            ])->save();

            if ($to->returnsStock() || ($to === OrderStatus::Returned && $restock)) {
                $this->returnStock($locked);
            }

            return [$locked, $from];
        });

        OrderStatusChanged::dispatch($order, $from, $to);

        return $order;
    }

    private function returnStock(Order $order): void
    {
        $items = OrderItem::query()
            ->where('order_id', $order->id)
            ->whereNotNull('product_variant_id')
            ->get();

        // Lock in id order, the same order PlaceOrder uses.
        $variants = ProductVariant::query()
            ->whereIn('id', $items->pluck('product_variant_id')->unique()->sort()->values())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $variants->get($item->product_variant_id)?->increment('stock', $item->quantity);
        }
    }
}
