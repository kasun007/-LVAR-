<?php

declare(strict_types=1);

use App\Domain\Catalogue\Enums\ProductStatus;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

it('lists every published product and the main pages in the sitemap', function (): void {
    $live = Product::factory()->published()->create(['slug' => 'satin-wrap-dress']);
    $draft = Product::factory()->create(['slug' => 'secret-draft', 'status' => ProductStatus::Draft]);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee(route('products.show', $live->slug), false)
        ->assertSee(route('pages.about'), false)
        ->assertDontSee($draft->slug, false);
});

it('shows a plain not-found page with a way home outside debug mode', function (): void {
    config(['app.debug' => false]);

    $this->get('/no-such-page')->assertNotFound()->assertInertia(fn (Assert $page) => $page
        ->component('error')
        ->where('status', 404)
        ->where('reference', null));
});

it('gives a server problem a reference number', function (): void {
    config(['app.debug' => false]);
    Illuminate\Support\Facades\Route::get('/boom', fn () => throw new RuntimeException('Broken'));

    $this->get('/boom')->assertStatus(500)->assertInertia(fn (Assert $page) => $page
        ->component('error')
        ->where('reference', fn (?string $reference) => is_string($reference) && strlen($reference) === 8));
});
