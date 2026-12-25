<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogue\Actions\SaveCollection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CollectionRequest;
use App\Http\Resources\CollectionResource;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Curated collections (PAGE-2). */
final class CollectionController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Collection::class);

        return Inertia::render('admin/collections/index', [
            'collections' => Collection::query()->withCount('products')->orderBy('position')->get()->map(fn (Collection $collection): array => [
                ...(new CollectionResource($collection))->resolve(),
                'isVisible' => $collection->is_visible,
                'products' => (int) $collection->getAttribute('products_count'),
                'editUrl' => route('admin.collections.edit', $collection->id, absolute: false),
            ])->all(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Collection::class);

        return Inertia::render('admin/collections/edit', ['collection' => null, 'products' => $this->products()]);
    }

    public function store(CollectionRequest $request, SaveCollection $save): RedirectResponse
    {
        Gate::authorize('create', Collection::class);

        $collection = $save->handle(
            trim($request->string('name')->toString()),
            $request->filled('story') ? $request->string('story')->toString() : null,
            $request->boolean('is_visible', true),
            $request->productIds(),
            $this->hero($request),
        );

        return redirect()->route('admin.collections.edit', $collection->id)->with('status', 'Collection created.');
    }

    public function edit(int $collection): Response
    {
        Gate::authorize('update', Collection::class);

        $collection = Collection::query()->with('products')->findOrFail($collection);

        return Inertia::render('admin/collections/edit', [
            'collection' => [
                ...(new CollectionResource($collection))->resolve(),
                'isVisible' => $collection->is_visible,
                'productIds' => $collection->products->pluck('id')->all(),
            ],
            'products' => $this->products(),
        ]);
    }

    public function update(CollectionRequest $request, int $collection, SaveCollection $save): RedirectResponse
    {
        Gate::authorize('update', Collection::class);

        $save->handle(
            trim($request->string('name')->toString()),
            $request->filled('story') ? $request->string('story')->toString() : null,
            $request->boolean('is_visible'),
            $request->productIds(),
            $this->hero($request),
            Collection::query()->findOrFail($collection),
        );

        return back()->with('status', 'Collection saved.');
    }

    /** @return list<array{id: int, name: string}> */
    private function products(): array
    {
        return array_values(Product::query()->orderBy('name')->get(['id', 'name'])->map(fn (Product $product): array => ['id' => $product->id, 'name' => $product->name])->all());
    }

    private function hero(CollectionRequest $request): ?string
    {
        $file = $request->file('hero');

        return $file instanceof UploadedFile ? (string) $file->getRealPath() : null;
    }
}
