<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Bag\Data\Shopper;
use App\Domain\Bag\Queries\BagContentsQuery;
use App\Domain\Settings\SiteSettings;
use App\Domain\Wishlist\Queries\WishlistQuery;
use App\Http\Resources\BagResource;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('store.name'),
            'store' => [
                'name' => config('store.name'),
            ],
            'announcement' => app(SiteSettings::class)->announcement(),
            // The bag is the same on every page (NAV-3, BAG-3). Guests
            // without a token yet (such as error pages) get an empty one.
            'bag' => fn (): array => $this->bag($request),
            'wishlist' => fn (): array => $this->hasShopper($request) ? app(WishlistQuery::class)->productIds(app(Shopper::class)) : [],
            'auth' => [
                // Only what the interface needs; never the whole model.
                'user' => $request->user()?->only(['id', 'name', 'email']),
            ],
            // A one-line confirmation after an admin or account save.
            'status' => fn (): ?string => is_string($status = $request->session()->get('status')) ? $status : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /** @return array<string, mixed> */
    private function bag(Request $request): array
    {
        $contents = $this->hasShopper($request)
            ? app(BagContentsQuery::class)->handle(app(Shopper::class))
            : \App\Domain\Bag\Data\BagContents::empty();

        return (new BagResource($contents))->resolve($request);
    }

    private function hasShopper(Request $request): bool
    {
        return $request->user() !== null || is_string($request->attributes->get(IdentifyShopper::ATTRIBUTE));
    }
}
