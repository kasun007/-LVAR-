<?php

declare(strict_types=1);

namespace App\Http\Middleware;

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
            'announcement' => $this->announcement(),
            // Phase 5 replaces this with the shopper's bag.
            'bag' => [
                'count' => 0,
            ],
            'auth' => [
                // Only what the interface needs; never the whole model.
                'user' => $request->user()?->only(['id', 'name', 'email']),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The bar above the header (NAV-6), or null when it is hidden.
     *
     * @return array{text: string, href: string|null}|null
     */
    private function announcement(): ?array
    {
        $text = config('store.announcement.text');

        if (! is_string($text) || $text === '') {
            return null;
        }

        $href = config('store.announcement.href');

        return [
            'text' => $text,
            'href' => is_string($href) && $href !== '' ? $href : null,
        ];
    }
}
