<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Models\ProductImage;
use Illuminate\Contracts\Filesystem\Filesystem;

/** Removes an image and its files (ADM-2). */
final readonly class DeleteProductImage
{
    public function __construct(private Filesystem $disk) {}

    public function handle(ProductImage $image): void
    {
        $this->disk->deleteDirectory(dirname($image->path));
        $image->delete();
    }
}
