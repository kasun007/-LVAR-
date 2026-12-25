<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogue\Actions\DeleteProduct;
use App\Domain\Catalogue\Actions\SaveProduct;
use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** ADM-1, ADM-2, ADM-4, ADM-5: products, their images and stock (picture 09). */
final class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim($request->string('search')->toString());
        $status = ProductStatus::tryFrom($request->string('status')->toString());

        $products = Product::query()
            ->with(['category', 'images', 'variants'])
            ->when($search !== '', fn (Builder $query) => $query->whereRaw('lower(name) like ?', ['%'.addcslashes(mb_strtolower($search), '%_\\').'%']))
            ->when($status, fn (Builder $query, ProductStatus $status) => $query->where('status', $status))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/products/index', [
            'filters' => ['search' => $search, 'status' => $status?->value],
            'statuses' => $this->statuses(),
            'products' => [
                'data' => $products->getCollection()->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category->name,
                    'price' => $product->price()->format(),
                    'status' => $product->status->value,
                    'statusLabel' => $product->status->label(),
                    'stock' => (int) $product->variants->sum('stock'),
                    'imageUrl' => $product->images->first()?->url(),
                    'editUrl' => route('admin.products.edit', $product->id, absolute: false),
                ])->values()->all(),
                'links' => ['previous' => $products->previousPageUrl(), 'next' => $products->nextPageUrl()],
                'total' => $products->total(),
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Product::class);

        return Inertia::render('admin/products/edit', [
            'product' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(ProductRequest $request, SaveProduct $save): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $product = $save->handle($request->toData());

        return redirect()->route('admin.products.edit', $product->id)
            ->with('status', 'Product created. Add its images, colours and stock.');
    }

    public function edit(int $product): Response
    {
        Gate::authorize('update', Product::class);

        $product = Product::withTrashed()
            ->with(['images.colour', 'variants.colour', 'collections'])
            ->findOrFail($product);

        $colours = $product->variants->groupBy('colour_id');

        return Inertia::render('admin/products/edit', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'url' => route('products.show', $product->slug, absolute: false),
                'category_id' => $product->category_id,
                'description' => $product->description,
                'information' => $product->information ?? '',
                'fabric' => $product->fabric ?? '',
                'care' => $product->care ?? '',
                'price_lkr' => $product->price_lkr,
                'label' => $product->label->value ?? '',
                'status' => $product->status->value,
                'is_featured' => $product->is_featured,
                'collection_ids' => $product->collections->pluck('id')->all(),
                'images' => $product->images->map(fn (ProductImage $image): array => [
                    'id' => $image->id,
                    'url' => $image->url(),
                    'view' => $image->view->value,
                    'colourId' => $image->colour_id,
                    'alt' => $image->alt,
                ])->values()->all(),
                'stock' => $colours->map(fn ($variants, $colourId): array => [
                    'colourId' => (int) $colourId,
                    'colour' => $variants->first()?->colour->name,
                    'hex' => $variants->first()?->colour->hex,
                    'variants' => $variants
                        ->sortBy(fn (ProductVariant $variant): int => $variant->size->position())
                        ->values()
                        ->map(fn (ProductVariant $variant): array => ['id' => $variant->id, 'size' => $variant->size->value, 'stock' => $variant->stock, 'sku' => $variant->sku])
                        ->all(),
                ])->values()->all(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(ProductRequest $request, int $product, SaveProduct $save): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $save->handle($request->toData(), Product::withTrashed()->findOrFail($product));

        return back()->with('status', 'Changes saved. They show in the store now.');
    }

    public function destroy(int $product, DeleteProduct $delete): RedirectResponse
    {
        Gate::authorize('delete', Product::class);

        $archived = $delete->handle(Product::query()->findOrFail($product));

        return redirect()->route('admin.products.index')->with('status', $archived
            ? 'This product has been sold, so it was archived instead of deleted. Past orders keep it.'
            : 'Product deleted.');
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'categories' => Category::query()->orderBy('position')->get(['id', 'name'])->toArray(),
            'collections' => Collection::query()->orderBy('position')->get(['id', 'name'])->toArray(),
            'colours' => Colour::query()->orderBy('name')->get(['id', 'name', 'hex'])->toArray(),
            'statuses' => $this->statuses(),
            'labels' => array_map(fn (ProductLabel $label): array => ['value' => $label->value, 'label' => $label->label()], ProductLabel::cases()),
            'sizes' => array_map(fn (Size $size): string => $size->value, Size::cases()),
            'views' => ['front', 'back', 'detail'],
        ];
    }

    /** @return list<array{value: string, label: string}> */
    private function statuses(): array
    {
        return array_map(fn (ProductStatus $status): array => ['value' => $status->value, 'label' => $status->label()], ProductStatus::cases());
    }
}
