<?php

declare(strict_types=1);

use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/*
| The database enforces the rules in DESIGN section 4 itself, so no code
| path, including a future one, can break them.
*/

it('ADM-4 keeps each colour and size of a product as one stock item', function (): void {
    $variant = ProductVariant::factory()->create(['size' => Size::M]);

    ProductVariant::factory()->create([
        'product_id' => $variant->product_id,
        'colour_id' => $variant->colour_id,
        'size' => Size::M,
    ]);
})->throws(UniqueConstraintViolationException::class);

it('ADM-4 allows the same size in another colour', function (): void {
    $variant = ProductVariant::factory()->create(['size' => Size::M]);

    $other = ProductVariant::factory()->create([
        'product_id' => $variant->product_id,
        'colour_id' => Colour::factory(),
        'size' => Size::M,
    ]);

    expect($other->exists)->toBeTrue();
});

it('never lets stock fall below zero', function (): void {
    $variant = ProductVariant::factory()->withStock(1)->create();

    DB::table('product_variants')->where('id', $variant->id)->update(['stock' => -1]);
})->throws(QueryException::class, 'product_variants_stock_check');

it('gives every variant its own SKU', function (): void {
    ProductVariant::factory()->create(['sku' => 'LF-SAME']);
    ProductVariant::factory()->create(['sku' => 'LF-SAME']);
})->throws(UniqueConstraintViolationException::class);

it('never stores a negative price', function (): void {
    $product = Product::factory()->create();

    DB::table('products')->where('id', $product->id)->update(['price_lkr' => -100]);
})->throws(QueryException::class, 'products_price_lkr_check');

it('CAT-2 accepts only the New arrival and Bestseller labels', function (): void {
    $product = Product::factory()->create();

    DB::table('products')->where('id', $product->id)->update(['label' => 'sale']);
})->throws(QueryException::class, 'products_label_check');

it('accepts only draft, published and archived', function (): void {
    $product = Product::factory()->create();

    DB::table('products')->where('id', $product->id)->update(['status' => 'hidden']);
})->throws(QueryException::class, 'products_status_check');

it('keeps slugs unique', function (): void {
    Product::factory()->create(['slug' => 'bias-slip-dress']);
    Product::factory()->create(['slug' => 'bias-slip-dress']);
})->throws(UniqueConstraintViolationException::class);

it('refuses to mass assign status, price or stock', function (string $model, string $attribute): void {
    new $model([$attribute => 1]);
})->with([
    [Product::class, 'status'],
    [Product::class, 'price_lkr'],
    [Product::class, 'sold_count'],
    [ProductVariant::class, 'stock'],
])->throws(MassAssignmentException::class);

it('has a trigram index on product names for search', function (): void {
    $index = DB::selectOne("select indexdef from pg_indexes where indexname = 'products_name_trgm_index'");

    expect($index->indexdef)->toContain('gin_trgm_ops');
});

it('shows only published products whose date has come', function (): void {
    $live = Product::factory()->published()->create();
    Product::factory()->draft()->create();
    Product::factory()->archived()->create(['published_at' => now()->subDay()]);
    Product::factory()->create(['status' => ProductStatus::Published, 'published_at' => now()->addDay()]);

    expect(Product::query()->published()->pluck('id')->all())->toBe([$live->id]);
});

it('knows when every variant has sold out', function (): void {
    $soldOut = Product::factory()->published()->soldOut()->create()->load('variants');
    $inStock = Product::factory()->published()->inStock(2)->create()->load('variants');

    expect($soldOut->isSoldOut())->toBeTrue()
        ->and($inStock->isSoldOut())->toBeFalse();
});

it('CAT-1 lists each colour once, in the order added', function (): void {
    $product = Product::factory()->create();
    [$clay, $black] = Colour::factory()->count(2)->create();
    foreach ([[$clay, Size::S], [$clay, Size::M], [$black, Size::S]] as [$colour, $size]) {
        ProductVariant::factory()->for($product)->for($colour)->size($size)->create();
    }

    $colours = $product->load('variants.colour')->colours();

    expect(array_map(fn (Colour $colour): int => $colour->id, $colours))->toBe([$clay->id, $black->id]);
});

it('CAT-2 reads the label an admin set', function (): void {
    expect(Product::factory()->newArrival()->create()->label)->toBe(ProductLabel::NewArrival)
        ->and(Product::factory()->bestseller()->create()->label)->toBe(ProductLabel::Bestseller);
});

it('gives the price as Money', function (): void {
    expect(Product::factory()->priced(24_500)->create()->price()->format())->toBe('LKR 24,500');
});

it('fails loudly when a list touches a relation it did not load', function (): void {
    Product::factory()->count(2)->published()->inStock()->create();

    // Laravel allows it for a single model; lists are where N+1 queries hide.
    Product::query()->get()->first()?->variants;
})->throws(LazyLoadingViolationException::class);

it('keeps a deleted product for past orders', function (): void {
    $product = Product::factory()->create();

    $product->delete();

    expect(Product::withTrashed()->find($product->id))->not->toBeNull()
        ->and(Product::query()->find($product->id))->toBeNull();
});

it('ADM-3 lists visible categories in the order an admin set', function (): void {
    $second = Category::factory()->create(['position' => 2]);
    $first = Category::factory()->create(['position' => 1]);
    Category::factory()->hidden()->create(['position' => 0]);

    expect(Category::query()->visible()->pluck('id')->all())->toBe([$first->id, $second->id]);
});

it('PAGE-2 keeps a collection’s products in their curated order', function (): void {
    $collection = Collection::factory()->create();
    [$a, $b] = Product::factory()->count(2)->create();
    $collection->products()->attach([$a->id => ['position' => 2], $b->id => ['position' => 1]]);

    expect($collection->products()->pluck('products.id')->all())->toBe([$b->id, $a->id]);
});
