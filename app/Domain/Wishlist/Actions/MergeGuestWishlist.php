<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Actions;

use App\Models\WishlistItem;
use Illuminate\Support\Facades\DB;

/** On sign-in, keeps what a visitor saved by moving it to their account. */
final class MergeGuestWishlist
{
    public function handle(string $guestToken, int $userId): void
    {
        DB::transaction(function () use ($guestToken, $userId): void {
            $saved = WishlistItem::query()->where('user_id', $userId)->pluck('product_id')->all();

            $guestItems = WishlistItem::query()
                ->whereNull('user_id')
                ->where('guest_token', $guestToken)
                ->get();

            foreach ($guestItems as $item) {
                if (in_array($item->product_id, $saved, true)) {
                    $item->delete();

                    continue;
                }

                $item->update(['user_id' => $userId, 'guest_token' => null]);
            }
        });
    }
}
