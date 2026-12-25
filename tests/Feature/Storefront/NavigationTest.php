<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\PageSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->seed(PageSeeder::class));

dataset('storefront pages', [
    'home' => ['home'],
    'clothing' => ['products.index'],
    'new arrivals' => ['products.new-arrivals'],
    'collections' => ['collections.index'],
    'wishlist' => ['wishlist.index'],
    'about' => ['pages.about'],
    'contact' => ['pages.contact'],
    'faq' => ['pages.faq'],
    'shipping and returns' => ['pages.shipping-returns'],
]);

it('NAV-1 opens every page the navigation and footer link to', function (string $route): void {
    $this->get(route($route))->assertOk();
})->with('storefront pages');

it('NAV-1 opens Clothing with a category filter in the address', function (string $category): void {
    $this->get(route('products.index', ['category' => $category]))->assertOk();
})->with(['dresses', 'tops']);

it('NAV-2 sends a visitor from the account icon to sign in', function (): void {
    $this->get(route('account'))->assertRedirect(route('login'));
});

it('NAV-2 opens the account page for a signed-in customer', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('account'))
        ->assertOk();
});

it('shares the brand name from config/store.php with every page', function (): void {
    config(['store.name' => 'Test Label']);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('store.name', 'Test Label'));
});

it('NAV-6 shares the announcement text and link', function (): void {
    config(['store.announcement' => ['text' => 'New season', 'href' => '/new-arrivals']]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('announcement.text', 'New season')
            ->where('announcement.href', '/new-arrivals'));
});

it('NAV-6 hides the announcement bar when it has no text', function (): void {
    config(['store.announcement' => ['text' => null, 'href' => '/new-arrivals']]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('announcement', null));
});

it('NAV-6 shows the announcement without a link when none is set', function (): void {
    config(['store.announcement' => ['text' => 'Free delivery this week', 'href' => '']]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('announcement.href', null));
});

it('NAV-3 shares the bag count with every page', function (): void {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('bag.count', 0));
});

it('shares only the name, email and id of the signed-in shopper', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]));
});
