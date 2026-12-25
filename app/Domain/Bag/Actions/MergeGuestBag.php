<?php

declare(strict_types=1);

namespace App\Domain\Bag\Actions;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\ShopperBag;
use App\Domain\Shared\Quantity;
use App\Models\Bag;
use App\Models\BagItem;
use Illuminate\Support\Facades\DB;

/**
 * On sign-in, moves what a visitor put in their bag into their account's
 * bag (DESIGN section 5). Quantities of the same size add together, never
 * beyond the stock or ten, and the guest bag is deleted.
 */
final readonly class MergeGuestBag
{
    public function __construct(private ShopperBag $bags) {}

    public function handle(string $guestToken, int $userId): void
    {
        DB::transaction(function () use ($guestToken, $userId): void {
            $guest = Bag::query()
                ->where('guest_token', $guestToken)
                ->whereNull('user_id')
                ->with('items.variant')
                ->lockForUpdate()
                ->first();

            if (! $guest instanceof Bag) {
                return;
            }

            $bag = $this->bags->findOrCreate(Shopper::user($userId));

            foreach ($guest->items as $guestItem) {
                $stock = $guestItem->variant->stock;

                if ($stock < 1) {
                    continue;
                }

                $item = BagItem::query()
                    ->where('bag_id', $bag->id)
                    ->where('product_variant_id', $guestItem->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                $wanted = Quantity::of($guestItem->quantity);

                if ($item instanceof BagItem) {
                    $wanted = $wanted->plus(Quantity::of($item->quantity));
                }

                $quantity = $wanted->capAt(min($stock, AddToBag::MAX_PER_LINE))->value;

                BagItem::query()->updateOrCreate(
                    ['bag_id' => $bag->id, 'product_variant_id' => $guestItem->product_variant_id],
                    ['quantity' => $quantity],
                );
            }

            $guest->delete();
        });
    }
}
