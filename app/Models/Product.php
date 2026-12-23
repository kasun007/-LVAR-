<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Shared\Money;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A garment or accessory. Price, status and sold count are never mass
 * assignable (DESIGN section 7): actions set them on purpose.
 *
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property string|null $information
 * @property string|null $fabric
 * @property string|null $care
 * @property int $price_lkr
 * @property ProductLabel|null $label
 * @property ProductStatus $status
 * @property bool $is_featured
 * @property int $sold_count
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Category $category
 * @property-read EloquentCollection<int, ProductImage> $images
 * @property-read EloquentCollection<int, ProductVariant> $variants
 * @property-read EloquentCollection<int, Collection> $collections
 */
#[Fillable(['category_id', 'name', 'slug', 'description', 'information', 'fabric', 'care', 'label', 'is_featured', 'published_at'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'status' => 'draft',
        'is_featured' => false,
        'sold_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'price_lkr' => 'integer',
            'label' => ProductLabel::class,
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'sold_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** @return BelongsToMany<Collection, $this> */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withPivot('position');
    }

    public function price(): Money
    {
        return Money::lkr($this->price_lkr);
    }

    /**
     * Published and with a publish date that has arrived.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ProductStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** Needs the variants loaded. */
    public function isSoldOut(): bool
    {
        return $this->variants->every(fn (ProductVariant $variant): bool => ! $variant->isInStock());
    }

    /**
     * The colours this product comes in, in the order they were added
     * (CAT-1). Needs variants.colour loaded.
     *
     * @return list<Colour>
     */
    public function colours(): array
    {
        return array_values($this->variants
            ->sortBy('id')
            ->map(fn (ProductVariant $variant): Colour => $variant->colour)
            ->unique('id')
            ->all());
    }
}
