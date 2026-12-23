<?php

declare(strict_types=1);

use App\Domain\Catalogue\Actions\ReorderProductImages;
use App\Domain\Catalogue\Actions\StoreProductImage;
use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Catalogue\Exceptions\InvalidProductImage;
use App\Jobs\GenerateImageVariants;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TestImages;

beforeEach(function (): void {
    Storage::fake('public');
    config(['store.image_disk' => 'public']);
});

function storeImage(Product $product, string $path, ImageView $view = ImageView::Front, ?Colour $colour = null): ProductImage
{
    return app(StoreProductImage::class)->handle($product, $path, $view, $colour, 'Bias slip dress, front');
}

it('ADM-2 stores an image under a new random name', function (): void {
    Queue::fake();
    $product = Product::factory()->create();

    $image = storeImage($product, TestImages::jpeg(800, 1000));

    expect($image->path)->toMatch('#^products/[0-9a-z]{26}/original\.jpg$#')
        ->and($image->width)->toBe(800)
        ->and($image->height)->toBe(1000);
    Storage::disk('public')->assertExists($image->path);
});

it('ADM-2 marks an image front, back or detail, and its colour', function (ImageView $view): void {
    Queue::fake();
    $product = Product::factory()->create();
    $colour = Colour::factory()->create();

    $image = storeImage($product, TestImages::jpeg(400, 500), $view, $colour);

    expect($image->view)->toBe($view)
        ->and($image->colour_id)->toBe($colour->id);
})->with(ImageView::cases());

it('ADM-2 puts each new image after the others', function (): void {
    Queue::fake();
    $product = Product::factory()->create();

    $first = storeImage($product, TestImages::jpeg(400, 500));
    $second = storeImage($product, TestImages::jpeg(400, 500), ImageView::Back);

    expect($first->position)->toBe(0)
        ->and($second->position)->toBe(1);
});

it('removes metadata such as location from the stored file', function (): void {
    Queue::fake();
    $product = Product::factory()->create();

    $image = storeImage($product, TestImages::jpeg(400, 500, orientation: 1, marker: 'GPS-6.9271-79.8612'));

    expect(Storage::disk('public')->get($image->path))->not->toContain('GPS-6.9271-79.8612')
        ->and(Storage::disk('public')->get($image->path))->not->toContain('Exif');
});

it('turns a photograph the right way up before removing its metadata', function (): void {
    Queue::fake();
    $product = Product::factory()->create();

    // Orientation 6: the camera was turned; the picture must be rotated 90° clockwise.
    $image = storeImage($product, TestImages::jpeg(600, 400, orientation: 6));

    expect([$image->width, $image->height])->toBe([400, 600]);
});

it('keeps PNG files as PNG', function (): void {
    Queue::fake();

    $image = storeImage(Product::factory()->create(), TestImages::png(300, 400));

    expect($image->path)->toEndWith('/original.png');
});

it('refuses files that are not JPEG, PNG or WebP', function (string $path): void {
    storeImage(Product::factory()->create(), $path);
})->with([
    'text pretending to be a JPEG' => fn (): string => TestImages::text(),
    'GIF' => fn (): string => TestImages::gif(10, 10),
])->throws(InvalidProductImage::class);

it('refuses files over 10 MB', function (): void {
    storeImage(Product::factory()->create(), TestImages::ofSize(10 * 1024 * 1024 + 1));
})->throws(InvalidProductImage::class, '10 MB');

it('stores nothing when an image is refused', function (): void {
    $product = Product::factory()->create();

    try {
        storeImage($product, TestImages::text());
    } catch (InvalidProductImage) {
        // Expected.
    }

    expect(ProductImage::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('queues the WebP copies once the image is saved', function (): void {
    Queue::fake();

    $image = storeImage(Product::factory()->create(), TestImages::jpeg(400, 500));

    Queue::assertPushed(GenerateImageVariants::class, fn (GenerateImageVariants $job): bool => $job->image->is($image));
});

it('makes WebP copies at each width up to the original', function (): void {
    Queue::fake();
    $image = storeImage(Product::factory()->create(), TestImages::jpeg(1700, 2000));

    (new GenerateImageVariants($image))->handle(app(App\Domain\Catalogue\Images\ImageEncoder::class));

    expect($image->fresh()?->variant_widths)->toBe([480, 960, 1600]);
    foreach ([480, 960, 1600] as $width) {
        Storage::disk('public')->assertExists($image->variantPath($width));
        expect(getimagesizefromstring(Storage::disk('public')->get($image->variantPath($width)))[0])->toBe($width);
    }
    Storage::disk('public')->assertMissing($image->variantPath(2400));
});

it('makes one copy at full width when the original is narrower than 480px', function (): void {
    Queue::fake();
    $image = storeImage(Product::factory()->create(), TestImages::jpeg(300, 400));

    (new GenerateImageVariants($image))->handle(app(App\Domain\Catalogue\Images\ImageEncoder::class));

    expect($image->fresh()?->variant_widths)->toBe([300]);
});

it('can make the copies again without harm', function (): void {
    Queue::fake();
    $image = storeImage(Product::factory()->create(), TestImages::jpeg(1000, 1200));
    $job = new GenerateImageVariants($image);

    $job->handle(app(App\Domain\Catalogue\Images\ImageEncoder::class));
    $job->handle(app(App\Domain\Catalogue\Images\ImageEncoder::class));

    expect($image->fresh()?->variant_widths)->toBe([480, 960]);
});

it('lists the copies for srcset', function (): void {
    $image = ProductImage::factory()->create(['path' => 'products/abc/original.jpg']);
    $image->forceFill(['variant_widths' => [480, 960]])->save();

    expect($image->srcset())->toBe('/storage/products/abc/480.webp 480w, /storage/products/abc/960.webp 960w');
});

it('ADM-2 reorders a product’s images', function (): void {
    $product = Product::factory()->create();
    [$a, $b, $c] = ProductImage::factory()->for($product)->count(3)->sequence(
        ['position' => 0], ['position' => 1], ['position' => 2],
    )->create();

    app(ReorderProductImages::class)->handle($product, [$c->id, $a->id, $b->id]);

    expect($product->images()->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);
});

it('refuses an order that leaves out or adds images', function (array $ids): void {
    $product = Product::factory()->create();
    $mine = ProductImage::factory()->for($product)->count(2)->create();
    $other = ProductImage::factory()->create();

    app(ReorderProductImages::class)->handle($product, array_map(
        fn (string $key): int => match ($key) {
            'first' => $mine[0]->id,
            'second' => $mine[1]->id,
            'other' => $other->id,
        },
        $ids,
    ));
})->with([
    'missing one' => [['first']],
    'another product’s image' => [['first', 'second', 'other']],
    'repeated' => [['first', 'first']],
])->throws(InvalidArgumentException::class);

it('says plainly when the original file is missing', function (): void {
    $image = ProductImage::factory()->create(['path' => 'products/gone/original.jpg']);

    (new GenerateImageVariants($image))->handle(app(App\Domain\Catalogue\Images\ImageEncoder::class));
})->throws(RuntimeException::class, 'is missing');

it('removes the stored file when the record cannot be saved', function (): void {
    Queue::fake();
    // Never saved, so the foreign key refuses the image record.
    $ghost = Product::factory()->make(['id' => 999_999]);

    try {
        storeImage($ghost, TestImages::jpeg(400, 500));
    } catch (Illuminate\Database\QueryException) {
        // Expected.
    }

    expect(Storage::disk('public')->allFiles())->toBe([])
        ->and(ProductImage::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});
