<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Catalogue\Images\ImageEncoder;
use App\Jobs\GenerateImageVariants;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Adds a photograph to a product (ADM-2). Checks the type and size, turns
 * it the right way up, removes its metadata, saves it under a new random
 * name, and queues the WebP copies (DESIGN section 5).
 */
final readonly class StoreProductImage
{
    public function __construct(
        private Filesystem $disk,
        private ImageEncoder $encoder,
    ) {}

    /**
     * @param  string  $path  a local file, such as an upload's temporary path
     *
     * @throws \App\Domain\Catalogue\Exceptions\InvalidProductImage
     */
    public function handle(
        Product $product,
        string $path,
        ImageView $view,
        ?Colour $colour = null,
        string $alt = '',
    ): ProductImage {
        $mime = $this->encoder->inspect($path);
        $picture = $this->encoder->load($path, $mime);

        $stored = 'products/'.Str::lower((string) Str::ulid()).'/original.'.ImageEncoder::TYPES[$mime];
        $this->disk->put($stored, $this->encoder->encode($picture, $mime));

        try {
            $image = DB::transaction(function () use ($product, $view, $colour, $alt, $stored, $picture): ProductImage {
                // Lock the product so two uploads cannot take the same position.
                Product::query()->withTrashed()->whereKey($product->id)->lockForUpdate()->first();

                $position = ProductImage::query()
                    ->where('product_id', $product->id)
                    ->max('position');

                return ProductImage::query()->create([
                    'product_id' => $product->id,
                    'colour_id' => $colour?->id,
                    'path' => $stored,
                    'view' => $view,
                    'alt' => $alt,
                    'position' => $position === null ? 0 : (int) $position + 1,
                    'width' => imagesx($picture),
                    'height' => imagesy($picture),
                ]);
            });
        } catch (Throwable $exception) {
            // Leave no orphaned file behind if the record could not be saved.
            $this->disk->delete($stored);

            throw $exception;
        }

        GenerateImageVariants::dispatch($image)->afterCommit();

        return $image;
    }
}
