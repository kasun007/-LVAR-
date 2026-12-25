<?php

declare(strict_types=1);

use App\Domain\Catalogue\Enums\ImageView;
use App\Models\Category;
use App\Models\City;
use App\Models\Collection;
use App\Models\District;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\User;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Support\BlockPlaceholders;
use Database\Seeders\Support\PlaceholderRenderer;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Queue::fake();
    Storage::fake('public');
    config(['store.image_disk' => 'public']);
    // Flat blocks keep these tests fast; the drawings are tested on their own.
    app()->instance(PlaceholderRenderer::class, new BlockPlaceholders);
});

it('seeds 24 published products over all six categories', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(Product::query()->published()->count())->toBe(24)
        ->and(Category::query()->visible()->pluck('name')->all())
        ->toBe(['Dresses', 'Tops', 'Shirts', 'Trousers', 'Skirts', 'Accessories']);

    foreach (Category::query()->withCount('products')->get() as $category) {
        expect($category->products_count)->toBe(4, "{$category->name} should have 4 products.");
    }
});

it('seeds some products that have sold out', function (): void {
    $this->seed(DatabaseSeeder::class);

    $products = Product::query()->with('variants')->get();

    expect($products->filter->isSoldOut()->count())->toBe(3)
        ->and($products->reject->isSoldOut()->count())->toBe(21);
});

it('gives every product a front photograph and a close detail', function (): void {
    // Stock photography has no back views; PDP-1's back view comes with the client's own photographs.
    $this->seed(DatabaseSeeder::class);

    foreach (Product::query()->with('images')->get() as $product) {
        $views = $product->images->map(fn ($image) => $image->view)->unique()->values()->all();

        expect($views)->toBe([ImageView::Front, ImageView::Detail], $product->name);
    }
});

it('ADM-4 seeds accessories in One size and clothing in XS to XL', function (): void {
    $this->seed(DatabaseSeeder::class);

    $bag = Product::query()->where('slug', 'straw-market-bag')->with('variants')->firstOrFail();
    $dress = Product::query()->where('slug', 'satin-slip-maxi-dress')->with('variants')->firstOrFail();

    expect($bag->variants->pluck('size.value')->unique()->values()->all())->toBe(['One size'])
        ->and($dress->variants->pluck('size.value')->unique()->values()->all())->toBe(['XS', 'S', 'M', 'L', 'XL']);
});

it('CHK-2 seeds all 25 districts, each with towns', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(District::query()->count())->toBe(25)
        ->and(District::query()->whereDoesntHave('cities')->count())->toBe(0)
        ->and(District::query()->distinct()->count('province'))->toBe(9);
});

it('CHK-3 seeds standard delivery everywhere and express only in Colombo', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(ShippingRate::query()->where('method', 'standard')->where('price_lkr', 450)->count())->toBe(25)
        ->and(ShippingRate::query()->where('method', 'express')->with('district')->get()->map(fn ($rate) => [$rate->district->name, $rate->price_lkr])->all())
        ->toBe([['Colombo', 950]]);
});

it('can be run again without making duplicates', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Product::query()->count())->toBe(24)
        ->and(District::query()->count())->toBe(25)
        ->and(City::query()->count())->toBe(City::query()->distinct()->count('name'))
        ->and(ShippingRate::query()->count())->toBe(26);
});

it('refuses to put placeholder products into production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    // Called directly: db:seed would stop at its production prompt first.
    app(CatalogueSeeder::class)->run();
})->throws(RuntimeException::class, 'must not be seeded in production');

it('seeds only reference data in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    expect(District::query()->count())->toBe(25)
        ->and(Product::query()->count())->toBe(0);
});

it('PAGE-2 gives every collection a header image and its products', function (): void {
    $this->seed(DatabaseSeeder::class);

    $collections = Collection::query()->visible()->withCount('products')->get();

    expect($collections->pluck('name')->all())->toBe(['The linen edit', 'Office hours', 'Coast weekend']);
    foreach ($collections as $collection) {
        expect($collection->products_count)->toBeGreaterThanOrEqual(5);
        Storage::disk('public')->assertExists((string) $collection->hero_path);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get((string) $collection->hero_path));
        expect($width)->toBe($height * 2);
    }
});

it('seeds sample customers and a local admin with plainly invented details', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('role', 'customer')->count())->toBe(7)
        ->and(User::query()->where('role', 'admin')->pluck('email')->all())->toBe(['admin@example.com'])
        ->and(User::query()->pluck('email')->every(fn (string $email): bool => str_ends_with($email, '@example.com')))->toBeTrue();
});

it('leaves room for real orders after the sample orders', function (): void {
    $this->seed(DatabaseSeeder::class);
    $highest = Order::query()->pluck('number')->map(fn (string $number): int => (int) substr($number, 3))->max();

    $next = (int) Illuminate\Support\Facades\DB::selectOne("select nextval('order_number_seq') as value")->value;

    expect(Order::query()->count())->toBeGreaterThan(0)
        ->and($next)->toBeGreaterThan($highest);
});
