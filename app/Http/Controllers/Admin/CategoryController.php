<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogue\Actions\ReorderCategories;
use App\Domain\Catalogue\Actions\SaveCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\ReorderRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** ADM-3: categories added, renamed, ordered and hidden. */
final class CategoryController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Category::class);

        return Inertia::render('admin/categories', [
            'categories' => Category::query()
                ->withCount('products')
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'isVisible' => $category->is_visible,
                    'products' => (int) $category->getAttribute('products_count'),
                ])->all(),
        ]);
    }

    public function store(CategoryRequest $request, SaveCategory $save): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $save->handle(trim($request->string('name')->toString()), $request->boolean('is_visible', true));

        return back()->with('status', 'Category added.');
    }

    public function update(CategoryRequest $request, int $category, SaveCategory $save): RedirectResponse
    {
        Gate::authorize('update', Category::class);

        $save->handle(trim($request->string('name')->toString()), $request->boolean('is_visible'), Category::query()->findOrFail($category));

        return back()->with('status', 'Category saved.');
    }

    public function reorder(ReorderRequest $request, ReorderCategories $reorder): RedirectResponse
    {
        Gate::authorize('update', Category::class);

        $reorder->handle($request->ids());

        return back();
    }
}
