<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Domain\Catalogue\CatalogueCache;
use App\Models\Category;
use Illuminate\Support\Str;

/** Adds, renames or hides a category (ADM-3). */
final readonly class SaveCategory
{
    public function __construct(private CatalogueCache $cache) {}

    public function handle(string $name, bool $visible, ?Category $category = null): Category
    {
        $category ??= new Category(['position' => (int) Category::query()->max('position') + 1]);

        $category->fill([
            'name' => $name,
            // The address stays stable after a rename, so shared links work.
            'slug' => $category->exists ? $category->slug : $this->uniqueSlug($name),
            'is_visible' => $visible,
        ])->save();

        $this->cache->clear();

        return $category;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
