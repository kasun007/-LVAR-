<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Catalogue\Queries\ProductRelations;
use App\Domain\Settings\SiteSettings;
use App\Http\Controllers\Controller;
use App\Http\Resources\CollectionResource;
use App\Http\Resources\ImageResource;
use App\Http\Resources\ProductCardResource;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HOME-1 to HOME-4: the campaign image, new arrivals, two categories, the
 * first collection and the brand story.
 */
final class HomeController extends Controller
{
    /** The two categories featured below new arrivals (picture 01). */
    private const array FEATURED_CATEGORIES = ['dresses', 'trousers'];

    public function __invoke(SiteSettings $settings): Response
    {
        $newArrivals = Product::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->with(ProductRelations::CARD)
            ->limit(4)
            ->get();

        return Inertia::render('storefront/home', [
            'hero' => $this->image($settings->homeHero()),
            'story' => $this->image($settings->homeStory()),
            'newArrivals' => ProductCardResource::collection($newArrivals)->resolve(),
            'categories' => $this->featuredCategories(),
            'feature' => $this->featuredCollection(),
        ]);
    }

    /**
     * Each featured category with the front photograph of its top product.
     *
     * @return list<array{name: string, url: string, image: array<string, mixed>|null}>
     */
    private function featuredCategories(): array
    {
        return array_values(Category::query()
            ->visible()
            ->whereIn('slug', self::FEATURED_CATEGORIES)
            ->get()
            ->sortBy(fn (Category $category): int|false => array_search($category->slug, self::FEATURED_CATEGORIES, true))
            ->values()
            ->map(function (Category $category): array {
                // The category's leading product: featured first, then best selling.
                $product = Product::query()
                    ->published()
                    ->where('category_id', $category->id)
                    ->whereHas('images', fn (Builder $images) => $images->where('view', ImageView::Front))
                    ->orderByDesc('is_featured')
                    ->orderByDesc('sold_count')
                    ->orderBy('id')
                    ->with(['images' => fn ($images) => $images->where('view', ImageView::Front)])
                    ->first();

                $image = $product?->images->first();

                return [
                    'name' => $category->name,
                    'url' => route('products.index', ['category' => $category->slug], absolute: false),
                    'image' => $image instanceof ProductImage ? (new ImageResource($image))->resolve() : null,
                ];
            })
            ->all());
    }

    /**
     * The collection shown as an editorial band: the first one the shop shows.
     *
     * @return array<string, mixed>|null
     */
    private function featuredCollection(): ?array
    {
        $collection = Collection::query()->visible()->first();

        return $collection === null ? null : (new CollectionResource($collection))->resolve();
    }

    /**
     * @param  array{path: string|null, alt: string}  $image
     * @return array{url: string, alt: string}|null
     */
    private function image(array $image): ?array
    {
        if ($image['path'] === null) {
            return null;
        }

        return [
            'url' => Storage::disk((string) config('store.image_disk'))->url($image['path']),
            'alt' => $image['alt'],
        ];
    }
}
