<?php

declare(strict_types=1);

use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Domain\Settings\SiteSettings;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Colour;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\TestImages;

beforeEach(function (): void {
    Storage::fake('public');
    Queue::fake();
    config(['store.image_disk' => 'public']);
    $this->actingAs(User::factory()->admin()->create());
    $this->dresses = Category::factory()->create(['name' => 'Dresses', 'slug' => 'dresses']);
});

/** @param  array<string, mixed>  $overrides */
function productForm(array $overrides = []): array
{
    return [
        'name' => 'Linen shift dress',
        'category_id' => test()->dresses->id,
        'description' => 'A straight shift in heavy linen.',
        'information' => '',
        'fabric' => '100% linen',
        'care' => 'Wash cold',
        'price_lkr' => 8900,
        'label' => 'new',
        'status' => 'published',
        'is_featured' => false,
        'collection_ids' => [],
        ...$overrides,
    ];
}

it('ADM-1 adds a product that appears in the store without a release', function (): void {
    $this->post(route('admin.products.store'), productForm())->assertRedirect();

    $product = Product::query()->sole();
    expect($product->slug)->toBe('linen-shift-dress')
        ->and($product->price_lkr)->toBe(8900)
        ->and($product->published_at)->not->toBeNull();

    $this->get(route('products.show', $product->slug))->assertOk();
});

it('ADM-1 edits a product, and the store shows the change', function (): void {
    $this->post(route('admin.products.store'), productForm());
    $product = Product::query()->sole();

    $this->put(route('admin.products.update', $product->id), productForm(['name' => 'Linen shift dress, long']))->assertRedirect();

    expect($product->fresh()?->name)->toBe('Linen shift dress, long')
        ->and($product->fresh()?->slug)->toBe('linen-shift-dress');
});

it('ADM-1 keeps a draft out of the store', function (): void {
    $this->post(route('admin.products.store'), productForm(['status' => 'draft']));

    $this->get(route('products.show', Product::query()->sole()->slug))->assertNotFound();
});

it('explains price and required-field mistakes beside their fields', function (): void {
    $this->post(route('admin.products.store'), productForm(['name' => '', 'price_lkr' => '8,900']))
        ->assertSessionHasErrors(['name', 'price_lkr' => 'Enter the price in whole rupees, without commas.']);
});

it('ADM-1 deletes a product that never sold', function (): void {
    $product = Product::factory()->published()->create();

    $this->delete(route('admin.products.destroy', $product->id))->assertRedirect(route('admin.products.index'));

    expect(Product::query()->find($product->id))->toBeNull();
});

it('archives, never removes, a product that has been sold', function (): void {
    $variant = ProductVariant::factory()->create();
    $order = Order::factory()->create();
    (new OrderItem)->forceFill(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'name' => 'x', 'colour' => 'x', 'size' => 'M', 'sku' => 'x', 'unit_price_lkr' => 100, 'quantity' => 1])->save();

    $this->delete(route('admin.products.destroy', $variant->product_id));

    expect(Product::query()->find($variant->product_id)?->status)->toBe(ProductStatus::Archived);
});

it('ADM-5 keeps the price paid on past orders when the price changes', function (): void {
    $this->post(route('admin.products.store'), productForm(['price_lkr' => 8900]));
    $product = Product::query()->sole();
    $order = Order::factory()->create();
    (new OrderItem)->forceFill(['order_id' => $order->id, 'product_variant_id' => null, 'name' => $product->name, 'colour' => 'Sage', 'size' => 'M', 'sku' => 'x', 'unit_price_lkr' => 8900, 'quantity' => 1])->save();

    $this->put(route('admin.products.update', $product->id), productForm(['price_lkr' => 9900]));

    expect($product->fresh()?->price_lkr)->toBe(9900)
        ->and($order->items()->sole()->unit_price_lkr)->toBe(8900);
});

it('ADM-2 uploads several images, marked front, back or detail', function (): void {
    $product = Product::factory()->create();
    $colour = Colour::factory()->create();

    $this->post(route('admin.products.images.store', $product->id), [
        'images' => [
            new UploadedFile(TestImages::jpeg(600, 800), 'front.jpg', 'image/jpeg', null, true),
            new UploadedFile(TestImages::png(600, 800), 'front-2.png', 'image/png', null, true),
        ],
        'view' => 'back',
        'colour_id' => $colour->id,
    ])->assertRedirect();

    expect($product->images()->count())->toBe(2)
        ->and($product->images()->pluck('view')->unique()->all())->toBe([ImageView::Back])
        ->and($product->images()->first()?->colour_id)->toBe($colour->id);
});

it('ADM-2 refuses files that are not images', function (): void {
    $product = Product::factory()->create();

    $this->post(route('admin.products.images.store', $product->id), [
        'images' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        'view' => 'front',
    ])->assertSessionHasErrors(['images.0' => 'Choose JPEG, PNG or WebP images.']);
});

it('ADM-2 orders images and changes how they are marked', function (): void {
    $product = Product::factory()->create();
    [$a, $b] = ProductImage::factory()->for($product)->count(2)->sequence(['position' => 0], ['position' => 1])->create();

    $this->put(route('admin.products.images.reorder', $product->id), ['ids' => [$b->id, $a->id]]);
    $this->put(route('admin.products.images.update', [$product->id, $a->id]), ['view' => 'detail', 'colour_id' => null, 'alt' => 'Close view']);

    expect($product->images()->pluck('id')->all())->toBe([$b->id, $a->id])
        ->and($a->fresh()?->view)->toBe(ImageView::Detail);
});

it('ADM-2 removes an image and its files', function (): void {
    $product = Product::factory()->create();
    $image = ProductImage::factory()->for($product)->create(['path' => 'products/abc/original.jpg']);
    Storage::disk('public')->put('products/abc/original.jpg', 'x');

    $this->delete(route('admin.products.images.destroy', [$product->id, $image->id]));

    expect(ProductImage::query()->find($image->id))->toBeNull();
    Storage::disk('public')->assertMissing('products/abc/original.jpg');
});

it('ADM-4 adds a colour in chosen sizes, each its own stock item', function (): void {
    $product = Product::factory()->create();

    $this->post(route('admin.products.colours.store', $product->id), ['name' => 'Sage', 'hex' => '#8a9279', 'sizes' => ['S', 'M', 'L']])->assertRedirect();

    $variants = $product->variants()->with('colour')->get();
    expect($variants)->toHaveCount(3)
        ->and($variants->pluck('size')->map->value->all())->toBe(['S', 'M', 'L'])
        ->and($variants->pluck('stock')->unique()->all())->toBe([0])
        ->and($variants->first()?->colour->name)->toBe('Sage');
});

it('ADM-4 sets the stock of each colour and size', function (): void {
    $product = Product::factory()->create();
    $small = ProductVariant::factory()->for($product)->size(Size::S)->withStock(1)->create();
    $medium = ProductVariant::factory()->for($product)->size(Size::M)->withStock(1)->create();

    $this->put(route('admin.products.stock.update', $product->id), ['stock' => [$small->id => 7, $medium->id => 0]])->assertRedirect();

    expect($small->fresh()?->stock)->toBe(7)->and($medium->fresh()?->stock)->toBe(0);
});

it('refuses negative stock and another product’s sizes', function (): void {
    $product = Product::factory()->create();
    $mine = ProductVariant::factory()->for($product)->create();
    $theirs = ProductVariant::factory()->create(['stock' => 4]);

    $this->put(route('admin.products.stock.update', $product->id), ['stock' => [$mine->id => -2]])->assertSessionHasErrors('stock.'.$mine->id);

    expect(fn () => $this->withoutExceptionHandling()->put(route('admin.products.stock.update', $product->id), ['stock' => [$theirs->id => 0]]))
        ->toThrow(InvalidArgumentException::class);
    expect($theirs->fresh()?->stock)->toBe(4);
});

it('ADM-6 lists low and sold-out sizes', function (): void {
    $product = Product::factory()->published()->create(['name' => 'Linen culottes']);
    ProductVariant::factory()->for($product)->size(Size::S)->withStock(0)->create();
    ProductVariant::factory()->for($product)->size(Size::M)->withStock(2)->create();
    ProductVariant::factory()->for($product)->size(Size::L)->withStock(9)->create();

    $this->get(route('admin.inventory.index'))->assertInertia(fn (Assert $page) => $page
        ->has('variants', 2)
        ->where('variants.0.status', 'Sold out')
        ->where('variants.1.status', 'Low stock'));
});

it('ADM-3 adds, renames, orders and hides categories, and the store follows', function (): void {
    Product::factory()->published()->create(['category_id' => $this->dresses->id]);

    $this->post(route('admin.categories.store'), ['name' => 'Kaftans', 'is_visible' => true])->assertRedirect();
    $kaftans = Category::query()->where('name', 'Kaftans')->sole();
    $this->put(route('admin.categories.update', $this->dresses->id), ['name' => 'Day dresses', 'is_visible' => true]);
    $this->put(route('admin.categories.reorder'), ['ids' => [$kaftans->id, $this->dresses->id]]);

    $this->get(route('products.index'))->assertInertia(fn (Assert $page) => $page
        ->where('categories', [['name' => 'Kaftans', 'slug' => 'kaftans'], ['name' => 'Day dresses', 'slug' => 'dresses']]));

    $this->put(route('admin.categories.update', $kaftans->id), ['name' => 'Kaftans', 'is_visible' => false]);

    $this->get(route('products.index'))->assertInertia(fn (Assert $page) => $page
        ->where('categories', [['name' => 'Day dresses', 'slug' => 'dresses']]));
});

it('saves a collection with its products in order', function (): void {
    [$a, $b] = Product::factory()->published()->count(2)->create();

    $this->post(route('admin.collections.store'), ['name' => 'Resort', 'story' => 'For the coast.', 'is_visible' => true, 'product_ids' => [$b->id, $a->id]])->assertRedirect();

    expect(Collection::query()->sole()->products()->pluck('products.id')->all())->toBe([$b->id, $a->id]);
});

it('NAV-6 changes the announcement text and link, or hides it', function (): void {
    $this->put(route('admin.settings.announcement'), ['text' => 'Free delivery this weekend', 'href' => '/new-arrivals', 'visible' => true])->assertRedirect();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('announcement', ['text' => 'Free delivery this weekend', 'href' => '/new-arrivals']));

    $this->put(route('admin.settings.announcement'), ['text' => 'Free delivery this weekend', 'href' => '', 'visible' => false]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('announcement', null));
});

it('NAV-6 refuses a link that is neither a store page nor https', function (): void {
    $this->put(route('admin.settings.announcement'), ['text' => 'Hello', 'href' => 'javascript:alert(1)', 'visible' => true])
        ->assertSessionHasErrors('href');
});

it('HOME-1 replaces the home campaign picture', function (): void {
    $this->post(route('admin.settings.home-image'), [
        'key' => 'home_hero',
        'image' => new UploadedFile(TestImages::jpeg(1600, 900), 'campaign.jpg', 'image/jpeg', null, true),
        'alt' => 'A woman in linen by the sea',
    ])->assertRedirect();

    $hero = app(SiteSettings::class)->homeHero();
    expect($hero['alt'])->toBe('A woman in linen by the sea');
    Storage::disk('public')->assertExists((string) $hero['path']);
});
