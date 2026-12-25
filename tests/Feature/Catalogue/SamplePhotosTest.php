<?php

declare(strict_types=1);

use App\Domain\Catalogue\Enums\ImageView;
use App\Models\Collection;
use App\Models\Product;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\Support\PhotoCropper;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TestImages;

function samplePhotosDirectory(): string
{
    return base_path('database/seeders/photos');
}

it('cuts a portrait photograph to the 3:4 product shape', function (): void {
    $file = (new PhotoCropper)->crop(TestImages::jpeg(1400, 2100), PhotoCropper::PRODUCT);

    expect(array_slice((array) getimagesize($file), 0, 2))->toBe([1400, 1867]);
});

it('cuts a landscape photograph to the 3:4 product shape', function (): void {
    $file = (new PhotoCropper)->crop(TestImages::jpeg(1600, 1000), PhotoCropper::PRODUCT, focusX: 0.3);

    expect(array_slice((array) getimagesize($file), 0, 2))->toBe([750, 1000]);
});

it('cuts a photograph to the 2:1 collection header shape', function (): void {
    $file = (new PhotoCropper)->crop(TestImages::jpeg(1400, 2100), PhotoCropper::HEADER);

    expect(array_slice((array) getimagesize($file), 0, 2))->toBe([1400, 700]);
});

it('zooms in for a detail view', function (): void {
    $file = (new PhotoCropper)->crop(TestImages::jpeg(1400, 2100), PhotoCropper::PRODUCT, zoom: 0.5);

    expect(array_slice((array) getimagesize($file), 0, 2))->toBe([700, 933]);
});

it('keeps the crop inside the photograph when the focus is at an edge', function (float $x, float $y): void {
    $file = (new PhotoCropper)->crop(TestImages::jpeg(80, 40, redCorner: true), PhotoCropper::PRODUCT, $x, $y, zoom: 0.5);

    expect(array_slice((array) getimagesize($file), 0, 2))->toBe([15, 20]);
})->with([[0.0, 0.0], [1.0, 1.0], [0.0, 1.0]]);

it('says which sample photograph is missing', function (): void {
    (new PhotoCropper)->crop('/tmp/no-such-photo.jpg', PhotoCropper::PRODUCT);
})->throws(RuntimeException::class, 'no-such-photo.jpg');

it('credits every sample photograph, and every credit has its photograph', function (): void {
    $credits = (string) file_get_contents(samplePhotosDirectory().'/CREDITS.md');
    preg_match_all('/`([\w-]+\.jpg)`/', $credits, $matches);

    $files = array_map('basename', glob(samplePhotosDirectory().'/*.jpg') ?: []);
    sort($files);
    $credited = array_values(array_unique($matches[1]));
    sort($credited);

    expect($files)->not->toBeEmpty()
        ->and($credited)->toBe($files);
});

it('seeds every product with photographs cut to 3:4, and every collection with a 2:1 header', function (): void {
    Queue::fake();
    Storage::fake('public');
    config(['store.image_disk' => 'public']);

    app(CatalogueSeeder::class)->run();

    foreach (Product::query()->with('images')->get() as $product) {
        expect($product->images->where('view', ImageView::Front))->not->toBeEmpty($product->name)
            ->and($product->images->where('view', ImageView::Detail))->toHaveCount(1);

        foreach ($product->images as $image) {
            expect(abs($image->width * 4 - $image->height * 3))->toBeLessThanOrEqual(4, "{$product->name}: {$image->width}x{$image->height}");
        }
    }

    foreach (Collection::query()->get() as $collection) {
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get((string) $collection->hero_path));
        expect($width)->toBe($height * 2);
    }
});

it('zooms no closer than the minimum width, so small photographs stay sharp', function (): void {
    $file = (new PhotoCropper)->crop(TestImages::jpeg(1400, 934), PhotoCropper::PRODUCT, zoom: 0.5, minWidth: 600);

    expect(array_slice((array) getimagesize($file), 0, 2))->toBe([600, 800]);
});
