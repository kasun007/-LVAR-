<?php

declare(strict_types=1);

namespace App\Domain\Bag;

use App\Domain\Bag\Data\Shopper;
use App\Models\Bag;

/**
 * Finds a shopper's bag, or starts one. Guest bags last 60 days.
 */
final class ShopperBag
{
    public const int GUEST_DAYS = 60;

    public function find(Shopper $shopper): ?Bag
    {
        return $shopper->isGuest()
            ? Bag::query()->where('guest_token', $shopper->guestToken)->whereNull('user_id')->first()
            : Bag::query()->where('user_id', $shopper->userId)->first();
    }

    public function findOrCreate(Shopper $shopper): Bag
    {
        $bag = $this->find($shopper);

        if ($bag instanceof Bag) {
            return $bag;
        }

        return $shopper->isGuest()
            ? Bag::query()->create(['guest_token' => $shopper->guestToken, 'expires_at' => now()->addDays(self::GUEST_DAYS)])
            : Bag::query()->create(['user_id' => $shopper->userId]);
    }
}
