<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Catalogue\Images\ImageEncoder;
use App\Models\ProductImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Makes WebP copies of a product photograph at 480, 960, 1600 and 2400px
 * wide (DESIGN section 5), never wider than the original. Safe to run more
 * than once.
 */
class GenerateImageVariants implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** @var list<int> */
    public const array WIDTHS = [480, 960, 1600, 2400];

    public int $tries = 3;

    public function __construct(public ProductImage $image) {}

    public function uniqueId(): string
    {
        return (string) $this->image->id;
    }

    public function handle(ImageEncoder $encoder): void
    {
        $disk = $this->disk();
        $bytes = $disk->get($this->image->path);

        if ($bytes === null) {
            throw new RuntimeException("The original of product image {$this->image->id} is missing at {$this->image->path}.");
        }

        $picture = $encoder->decode($bytes);
        $original = imagesx($picture);

        $widths = array_values(array_filter(self::WIDTHS, fn (int $width): bool => $width <= $original));

        // A narrow original still gets one copy, at its own width.
        if ($widths === []) {
            $widths = [$original];
        }

        foreach ($widths as $width) {
            $disk->put($this->image->variantPath($width), $encoder->webpAtWidth($picture, $width));
        }

        $this->image->forceFill(['variant_widths' => $widths])->save();
    }

    private function disk(): Filesystem
    {
        return Storage::disk((string) config('store.image_disk'));
    }
}
