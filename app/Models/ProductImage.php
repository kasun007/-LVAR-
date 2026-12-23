<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Catalogue\Enums\ImageView;
use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A photograph of a product in one colour, marked front, back or detail
 * (ADM-2). The original sits at `path`; WebP copies sit beside it, one per
 * width in variant_widths, once GenerateImageVariants has run.
 *
 * @property int $id
 * @property int $product_id
 * @property int|null $colour_id
 * @property string $path
 * @property ImageView $view
 * @property string $alt
 * @property int $position
 * @property int $width
 * @property int $height
 * @property list<int> $variant_widths
 * @property-read Product $product
 * @property-read Colour|null $colour
 */
#[Fillable(['product_id', 'colour_id', 'path', 'view', 'alt', 'position', 'width', 'height'])]
class ProductImage extends Model
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory;

    protected $attributes = [
        'variant_widths' => '[]',
        'alt' => '',
    ];

    protected function casts(): array
    {
        return [
            'view' => ImageView::class,
            'position' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'variant_widths' => 'array',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<Colour, $this> */
    public function colour(): BelongsTo
    {
        return $this->belongsTo(Colour::class);
    }

    /** Where the WebP copy of a given width is kept. */
    public function variantPath(int $width): string
    {
        return dirname($this->path)."/{$width}.webp";
    }

    public function url(): string
    {
        return Storage::disk((string) config('store.image_disk'))->url($this->path);
    }

    /**
     * "…/480.webp 480w, …/960.webp 960w" for the ProductImage component,
     * or an empty string until the copies exist.
     */
    public function srcset(): string
    {
        $disk = Storage::disk((string) config('store.image_disk'));

        return implode(', ', array_map(
            fn (int $width): string => $disk->url($this->variantPath($width))." {$width}w",
            $this->variant_widths,
        ));
    }
}
