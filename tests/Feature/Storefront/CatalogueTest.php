<?php

declare(strict_types=1);

use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Domain\Catalogue\Queries\ProductListQuery;
use App\Domain\Settings\SiteSettings;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Colour;
use App\Models\District;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function category(string $slug, int $position = 0): Category
{
    return Category::query()->where('slug', $slug)->first()
        ?? Category::factory()->create(['name' => ucfirst($slug), 'slug' => $slug, 'position' => $position]);
}

/** A published product with one colour in every clothing size and a front image. */
function liveProduct(array $attributes = [], ?string $categorySlug = 'dresses', int $stock = 5): Product
{
    $product = Product::factory()->published()->create([
        'category_id' => category($categorySlug ?? 'dresses')->id,
        ...$attributes,
    ]);
    $colour = Colour::factory()->create();

    foreach (Size::clothing() as $size) {
        ProductVariant::factory()->for($product)->for($colour)->size($size)->withStock($stock)->create();
    }

    ProductImage::factory()->for($product)->create(['colour_id' => $colour->id, 'view' => ImageView::Front]);

    return $product;
}

it('HOME-4 shows the newest products, featured categories and the campaign image', function (): void {
    liveProduct(['name' => 'Older', 'published_at' => now()->subDays(5)]);
    liveProduct(['name' => 'Newest', 'published_at' => now()->subDay()]);
    liveProduct(['name' => 'Wide trousers', 'published_at' => now()->subHour()], 'trousers');
    app(SiteSettings::class)->put('home_hero', ['path' => 'site/home-hero.jpg', 'alt' => 'A woman in white']);

    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/home')
        ->where('newArrivals.0.name', 'Wide trousers')
        ->where('newArrivals.1.name', 'Newest')
        ->where('hero.alt', 'A woman in white')
        ->has('categories', 2)
        ->where('categories.0.name', 'Dresses')
        ->where('categories.1.name', 'Trousers'));
});

it('HOME-4 features the first visible collection with its header image', function (): void {
    Collection::factory()->create(['name' => 'Hidden edit', 'is_visible' => false, 'position' => 0]);
    Collection::factory()->create(['name' => 'The linen edit', 'slug' => 'the-linen-edit', 'story' => 'Light cloth.', 'hero_path' => 'collections/the-linen-edit.jpg', 'is_visible' => true, 'position' => 1]);
    Collection::factory()->create(['name' => 'Office hours', 'is_visible' => true, 'position' => 2]);

    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('feature.name', 'The linen edit')
        ->where('feature.story', 'Light cloth.')
        ->where('feature.url', '/collections/the-linen-edit')
        ->where('feature.heroUrl', fn (string $url): bool => str_ends_with($url, 'collections/the-linen-edit.jpg')));
});

it('HOME-4 leaves out the collection feature when there are no visible collections', function (): void {
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('feature', null));
});

it('CAT-1 sends each card its image, name, LKR price and colours', function (): void {
    liveProduct(['name' => 'Satin wrap dress', 'price_lkr' => 13_500]);

    $this->get(route('products.index'))->assertInertia(fn (Assert $page) => $page
        ->where('products.0.name', 'Satin wrap dress')
        ->where('products.0.priceFormatted', 'LKR 13,500')
        ->has('products.0.colours', 1)
        ->has('products.0.colours.0.image.srcset')
        ->has('products.0.variants', 5));
});

it('never sends stock counts to the browser, only whether a size is available', function (): void {
    liveProduct(stock: 3);

    $this->get(route('products.index'))->assertInertia(fn (Assert $page) => $page
        ->where('products.0.variants.0.inStock', true)
        ->missing('products.0.variants.0.stock'));
});

it('CAT-6 filters by the category in the address and counts the results', function (): void {
    liveProduct(['name' => 'A dress'], 'dresses');
    liveProduct(['name' => 'A top'], 'tops');

    $this->get(route('products.index', ['category' => 'tops']))->assertInertia(fn (Assert $page) => $page
        ->where('total', 1)
        ->where('products.0.name', 'A top')
        ->where('filters.category', 'tops'));
});

it('CAT-6 shows everything for a category that does not exist', function (): void {
    liveProduct([], 'dresses');
    liveProduct([], 'tops');

    $this->get(route('products.index', ['category' => 'jackets']))->assertInertia(fn (Assert $page) => $page
        ->where('total', 2)
        ->where('filters.category', null));
});

it('CAT-7 sorts by price with any filter', function (string $sort, array $expected): void {
    liveProduct(['name' => 'Middle', 'price_lkr' => 9_000], 'dresses');
    liveProduct(['name' => 'Cheap', 'price_lkr' => 4_000], 'dresses');
    liveProduct(['name' => 'Dear', 'price_lkr' => 15_000], 'dresses');
    liveProduct(['name' => 'Other category', 'price_lkr' => 1_000], 'tops');

    $this->get(route('products.index', ['category' => 'dresses', 'sort' => $sort]))
        ->assertInertia(fn (Assert $page) => $page->where('products', fn ($products) => collect($products)->pluck('name')->all() === $expected));
})->with([
    'low to high' => ['price-low-high', ['Cheap', 'Middle', 'Dear']],
    'high to low' => ['price-high-low', ['Dear', 'Middle', 'Cheap']],
]);

it('CAT-7 puts featured products first, then the newest', function (): void {
    liveProduct(['name' => 'New', 'published_at' => now()->subDay()]);
    liveProduct(['name' => 'Featured', 'is_featured' => true, 'published_at' => now()->subDays(9)]);
    liveProduct(['name' => 'Old', 'published_at' => now()->subDays(5)]);

    $this->get(route('products.index'))->assertInertia(fn (Assert $page) => $page
        ->where('products', fn ($products) => collect($products)->pluck('name')->all() === ['Featured', 'New', 'Old']));
});

it('CAT-7 sorts bestsellers by how many have sold', function (): void {
    liveProduct(['name' => 'Few', 'sold_count' => 2]);
    liveProduct(['name' => 'Many', 'sold_count' => 90]);

    $this->get(route('products.index', ['sort' => 'bestselling']))->assertInertia(fn (Assert $page) => $page
        ->where('products.0.name', 'Many'));
});

it('PAGE-3 lists new arrivals latest first by default', function (): void {
    liveProduct(['name' => 'Featured but old', 'is_featured' => true, 'published_at' => now()->subDays(20)]);
    liveProduct(['name' => 'Latest', 'published_at' => now()->subHour()]);

    $this->get(route('products.new-arrivals'))->assertInertia(fn (Assert $page) => $page
        ->where('title', 'New arrivals')
        ->where('filters.sort', 'newest')
        ->where('products.0.name', 'Latest'));
});

it('loads 24 at a time and shows more on the next page without repeats', function (): void {
    foreach (range(1, ProductListQuery::PER_PAGE + 3) as $index) {
        liveProduct(['name' => "Piece {$index}", 'published_at' => now()->subDay()]);
    }

    $this->get(route('products.index'))->assertInertia(fn (Assert $page) => $page
        ->has('products', 24)
        ->where('hasMore', true)
        ->where('total', 27));

    $this->get(route('products.index', ['page' => 2]))->assertInertia(fn (Assert $page) => $page
        ->has('products', 27)
        ->where('hasMore', false)
        ->where('products', fn ($products) => collect($products)->pluck('id')->unique()->count() === 27));
});

it('gives each filtered list one official address', function (): void {
    liveProduct([], 'tops');

    $this->get(route('products.index', ['category' => 'tops', 'sort' => 'featured', 'page' => '1']))
        ->assertInertia(fn (Assert $page) => $page->where('canonical', route('products.index').'?category=tops'));
});

it('never shows drafts, archived products or ones not yet published', function (): void {
    liveProduct(['name' => 'Live']);
    liveProduct(['name' => 'Draft'])->forceFill(['status' => ProductStatus::Draft])->save();
    liveProduct(['name' => 'Archived'])->forceFill(['status' => ProductStatus::Archived])->save();
    liveProduct(['name' => 'Tomorrow', 'published_at' => now()->addDay()]);

    $this->get(route('products.index'))->assertInertia(fn (Assert $page) => $page
        ->where('total', 1)
        ->where('products.0.name', 'Live'));
});

it('PDP-3 shows a product with its sizes, details and gallery', function (): void {
    $product = liveProduct(['name' => 'Satin wrap dress', 'fabric' => '100% satin', 'care' => 'Hand wash']);

    $this->get(route('products.show', $product->slug))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/products/show')
        ->where('product.name', 'Satin wrap dress')
        ->where('product.fabric', '100% satin')
        ->where('product.care', 'Hand wash')
        ->has('product.images', 1)
        ->where('product.variants', fn ($variants) => collect($variants)->pluck('size')->all() === ['XS', 'S', 'M', 'L', 'XL']));
});

it('PDP-6 shows the delivery estimate from the delivery rates', function (): void {
    $district = District::query()->create(['name' => 'Colombo', 'province' => 'Western']);
    (new ShippingRate)->forceFill(['district_id' => $district->id, 'method' => 'standard', 'price_lkr' => 450, 'min_days' => 2, 'max_days' => 4])->save();
    $product = liveProduct();

    $this->get(route('products.show', $product->slug))->assertInertia(fn (Assert $page) => $page
        ->where('deliveryEstimate', 'Delivery in 2 to 4 working days'));
});

it('does not open a product that is not published', function (): void {
    $product = liveProduct();
    $product->forceFill(['status' => ProductStatus::Draft])->save();

    $this->get(route('products.show', $product->slug))->assertNotFound();
});

it('PDP-8 suggests other products that are in stock, from the same category first', function (): void {
    $product = liveProduct(['name' => 'This one'], 'dresses');
    liveProduct(['name' => 'Sold out dress'], 'dresses', stock: 0);
    liveProduct(['name' => 'Another dress', 'sold_count' => 1], 'dresses');
    liveProduct(['name' => 'A top', 'sold_count' => 99], 'tops');

    $this->get(route('products.show', $product->slug))->assertInertia(fn (Assert $page) => $page
        ->where('related', fn ($related) => collect($related)->pluck('name')->all() === ['Another dress', 'A top']));
});

it('CAT-9 suggests products matching a name, colour, category or fabric', function (string $term, string $expected): void {
    $linen = liveProduct(['name' => 'Oversized linen shirt', 'fabric' => '100% linen'], 'shirts');
    $linen->variants()->first()?->colour->update(['name' => 'Chalk white']);
    liveProduct(['name' => 'Satin wrap dress', 'fabric' => 'Satin'], 'dresses');

    $this->getJson(route('search', ['q' => $term]))
        ->assertOk()
        ->assertJsonPath('products.0.name', $expected);
})->with([
    'name' => ['oversized', 'Oversized linen shirt'],
    'misspelt name' => ['oversised linen', 'Oversized linen shirt'],
    'colour' => ['chalk', 'Oversized linen shirt'],
    'category' => ['dresses', 'Satin wrap dress'],
    'fabric' => ['satin', 'Satin wrap dress'],
]);

it('CAT-9 waits for two letters and treats % and _ as plain text', function (string $term): void {
    liveProduct(['name' => 'Satin wrap dress']);

    $this->getJson(route('search', ['q' => $term]))->assertJsonCount(0, 'products');
})->with(['s', '%', '__', '%%%']);

it('PAGE-2 lists visible collections, each with its own page and products', function (): void {
    $collection = Collection::factory()->create(['name' => 'Coast weekend', 'slug' => 'coast-weekend']);
    Collection::factory()->hidden()->create();
    $product = liveProduct(['name' => 'Satin slip skirt']);
    $draft = liveProduct(['name' => 'Draft piece']);
    $draft->forceFill(['status' => ProductStatus::Draft])->save();
    $collection->products()->attach([$product->id => ['position' => 0], $draft->id => ['position' => 1]]);

    $this->get(route('collections.index'))->assertInertia(fn (Assert $page) => $page
        ->has('collections', 1)
        ->where('collections.0.url', '/collections/coast-weekend'));

    $this->get(route('collections.show', 'coast-weekend'))->assertInertia(fn (Assert $page) => $page
        ->where('collection.name', 'Coast weekend')
        ->has('products', 1)
        ->where('products.0.name', 'Satin slip skirt'));
});

it('does not open a hidden collection', function (): void {
    $collection = Collection::factory()->hidden()->create();

    $this->get(route('collections.show', $collection->slug))->assertNotFound();
});

it('runs no more than 15 database queries on any storefront page', function (string $route, array $parameters): void {
    foreach (range(1, 30) as $index) {
        liveProduct(['slug' => "piece-{$index}"], $index % 2 === 0 ? 'dresses' : 'trousers');
    }
    $collection = Collection::factory()->create(['slug' => 'edit']);
    $collection->products()->attach(Product::query()->limit(10)->pluck('id'));

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route($route, $parameters))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(15);
})->with([
    'home' => ['home', []],
    'clothing' => ['products.index', []],
    'filtered' => ['products.index', ['category' => 'dresses', 'sort' => 'newest']],
    'new arrivals' => ['products.new-arrivals', []],
    'product' => ['products.show', ['slug' => 'piece-1']],
    'collections' => ['collections.index', []],
    'collection' => ['collections.show', ['slug' => 'edit']],
]);
