<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogue\Actions\DeleteProductImage;
use App\Domain\Catalogue\Actions\ReorderProductImages;
use App\Domain\Catalogue\Actions\StoreProductImage;
use App\Domain\Catalogue\Actions\UpdateProductImage;
use App\Domain\Catalogue\Enums\ImageView;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImageRequest;
use App\Http\Requests\Admin\ProductImagesRequest;
use App\Http\Requests\Admin\ReorderRequest;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/** ADM-2: several images per product, ordered and marked front, back or detail. */
final class ProductImageController extends Controller
{
    public function store(ProductImagesRequest $request, int $product, StoreProductImage $store): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $product = Product::withTrashed()->findOrFail($product);
        $colour = $request->filled('colour_id') ? Colour::query()->find($request->integer('colour_id')) : null;
        $view = ImageView::from($request->string('view')->toString());

        /** @var list<UploadedFile> $files */
        $files = (array) $request->file('images');

        foreach ($files as $file) {
            $store->handle($product, (string) $file->getRealPath(), $view, $colour, "{$product->name}, {$view->label()} view");
        }

        return back()->with('status', count($files) === 1 ? 'Image added.' : count($files).' images added.');
    }

    public function update(ProductImageRequest $request, int $product, int $image, UpdateProductImage $update): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $update->handle(
            $this->image($product, $image),
            ImageView::from($request->string('view')->toString()),
            $request->filled('colour_id') ? $request->integer('colour_id') : null,
            $request->string('alt')->toString(),
        );

        return back()->with('status', 'Image updated.');
    }

    public function destroy(int $product, int $image, DeleteProductImage $delete): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $delete->handle($this->image($product, $image));

        return back()->with('status', 'Image removed.');
    }

    public function reorder(ReorderRequest $request, int $product, ReorderProductImages $reorder): RedirectResponse
    {
        Gate::authorize('update', Product::class);

        $reorder->handle(Product::withTrashed()->findOrFail($product), $request->ids());

        return back();
    }

    private function image(int $product, int $image): ProductImage
    {
        return ProductImage::query()->where('product_id', $product)->findOrFail($image);
    }
}
