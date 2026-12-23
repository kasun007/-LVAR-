<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CollectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A curated set of products with its own page (PAGE-2).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $story
 * @property string|null $hero_path
 * @property int $position
 * @property bool $is_visible
 */
#[Fillable(['name', 'slug', 'story', 'hero_path', 'position', 'is_visible'])]
class Collection extends Model
{
    /** @use HasFactory<CollectionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_visible', true)->orderBy('position')->orderBy('id');
    }
}
