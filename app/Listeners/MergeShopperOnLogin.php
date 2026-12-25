<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Bag\Actions\MergeGuestBag;
use App\Domain\Wishlist\Actions\MergeGuestWishlist;
use App\Http\Middleware\IdentifyShopper;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

/**
 * Keeps a visitor's bag and wishlist when they sign in or register
 * (DESIGN section 5).
 */
final readonly class MergeShopperOnLogin
{
    public function __construct(
        private Request $request,
        private MergeGuestBag $mergeBag,
        private MergeGuestWishlist $mergeWishlist,
    ) {}

    public function handle(Login $event): void
    {
        $token = $this->request->attributes->get(IdentifyShopper::ATTRIBUTE) ?? $this->request->cookie(IdentifyShopper::COOKIE);
        $userId = $event->user->getAuthIdentifier();

        if (! is_string($token) || ! is_int($userId)) {
            return;
        }

        $this->mergeBag->handle($token, $userId);
        $this->mergeWishlist->handle($token, $userId);
    }
}
