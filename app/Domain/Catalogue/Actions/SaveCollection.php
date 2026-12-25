<?php

declare(strict_types=1);

namespace App\Domain\Catalogue\Actions;

use App\Models\Collection;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Creates or updates a curated collection and its products, in order (PAGE-2). */
final readonly class SaveCollection
{
    public function __construct(private Filesystem $disk) {}

    /**
     * @param  list<int>  $productIds  in the order they appear
     * @param  string|null  $heroPath  a local image file to use as the header
     */
    public function handle(
        string $name,
        ?string $story,
        bool $visible,
        array $productIds,
        ?string $heroPath = null,
        ?Collection $collection = null,
    ): Collection {
        return DB::transaction(function () use ($name, $story, $visible, $productIds, $heroPath, $collection): Collection {
            $collection ??= new Collection(['position' => (int) Collection::query()->max('position') + 1]);

            $collection->fill([
                'name' => $name,
                'slug' => $collection->exists ? $collection->slug : $this->uniqueSlug($name),
                'story' => $story,
                'is_visible' => $visible,
            ]);

            if ($heroPath !== null) {
                $stored = 'collections/'.Str::lower((string) Str::ulid()).'.jpg';
                $this->disk->put($stored, (string) file_get_contents($heroPath));
                $collection->hero_path = $stored;
            }

            $collection->save();

            $collection->products()->sync(array_combine(
                $productIds,
                array_map(fn (int $position): array => ['position' => $position], array_keys($productIds)),
            ));

            return $collection;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'collection';
        $slug = $base;
        $suffix = 2;

        while (Collection::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
