<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalogue\Actions\StoreProductImage;
use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\Support\BlockPlaceholders;
use Database\Seeders\Support\IllustratedPlaceholders;
use Database\Seeders\Support\PlaceholderRenderer;
use Database\Seeders\Support\PlaceholderRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * A demonstration catalogue: 24 products over the six categories, some
 * sold out, each with front, back and detail placeholders per colour, and
 * three collections with header images. Refuses to run in production,
 * where real products and photographs go.
 *
 * Pictures are garment drawings when Node is available (the dev image),
 * or flat colour blocks otherwise (tests and CI). Bind a
 * PlaceholderRenderer to choose.
 */
class CatalogueSeeder extends Seeder
{
    private const array CATEGORIES = ['Dresses', 'Tops', 'Shirts', 'Trousers', 'Skirts', 'Accessories'];

    private const array COLOURS = [
        'Black' => '#2b2927',
        'Ecru' => '#d6cab6',
        'Clay' => '#8d6a55',
        'Olive' => '#6a6751',
        'Bone' => '#ece6da',
        'Tobacco' => '#6b4a36',
        'Slate' => '#5d6468',
    ];

    /** How each category is drawn; a few accessories show their cloth instead. */
    private const array GARMENTS = [
        'Dresses' => 'dress',
        'Tops' => 'top',
        'Shirts' => 'shirt',
        'Trousers' => 'trousers',
        'Skirts' => 'skirt',
        'Accessories' => 'bag',
    ];

    private const array GARMENT_OVERRIDES = [
        'Silk square scarf' => 'cloth',
        'Leather belt' => 'cloth',
    ];

    private const string CARE_WOVEN = 'Machine wash cold on a gentle cycle. Dry flat in the shade. Cool iron on the reverse.';

    private const string CARE_DELICATE = 'Hand wash cold or dry clean. Do not wring. Steam to release creases.';

    /**
     * name, category, price, label, featured, colours, fabric, description,
     * stock: 'in' | 'sold-out' | list of sizes that have sold out | 'low'
     */
    private const array PRODUCTS = [
        ['Bias slip dress', 'Dresses', 24_500, 'new', true, ['Tobacco', 'Black', 'Bone'], '100% washed silk', 'Cut on the bias so the silk falls close without clinging. Fine straps and a low back.', 'in'],
        ['Linen column dress', 'Dresses', 27_900, null, true, ['Slate', 'Ecru'], '100% European linen', 'A straight column with a square neck, made from a heavy linen that softens with each wash.', 'low'],
        ['Wrap midi dress', 'Dresses', 31_500, 'bestseller', false, ['Black', 'Clay'], '70% viscose, 30% linen', 'A true wrap with a deep hem and long ties, so it can be worn close or easy.', 'in'],
        ['Pleated shirt dress', 'Dresses', 26_500, null, false, ['Olive', 'Bone'], '100% cotton poplin', 'A shirt collar over a fine knife-pleated skirt. Pockets in the side seams.', 'sold-out'],
        ['Scoop knit top', 'Tops', 7_900, 'new', false, ['Clay', 'Black', 'Bone'], '60% cotton, 40% modal', 'A close, fine-rib knit with a low scoop neck. Sits at the hip.', 'in'],
        ['Ribbed tank', 'Tops', 5_900, 'bestseller', false, ['Bone', 'Black'], '95% organic cotton, 5% elastane', 'A wide-rib tank with a high neck and a clean, turned hem.', 'in'],
        ['Draped jersey top', 'Tops', 9_500, null, false, ['Slate'], '100% Tencel jersey', 'Soft jersey gathered at one shoulder and falling in a loose drape.', 'low'],
        ['Cropped boat-neck top', 'Tops', 8_900, null, false, ['Ecru', 'Tobacco'], '100% cotton interlock', 'A wide boat neck and a cropped, boxy body with dropped shoulders.', ['XS', 'S']],
        ['Poplin camp shirt', 'Shirts', 14_900, null, false, ['Bone', 'Slate'], '100% cotton poplin', 'An open camp collar, short sleeves and a straight hem to wear untucked.', 'in'],
        ['Washed silk shirt', 'Shirts', 22_900, 'new', true, ['Olive', 'Black'], '100% sand-washed silk', 'A relaxed shirt in a matte, sand-washed silk with mother-of-pearl buttons.', 'in'],
        ['Oversized linen shirt', 'Shirts', 16_900, 'bestseller', false, ['Ecru', 'Clay'], '100% European linen', 'Cut long and wide through the body, with a single chest pocket.', 'in'],
        ['Fitted cotton shirt', 'Shirts', 13_500, null, false, ['Bone'], '100% cotton oxford', 'A close fit with darts at the back and a narrow collar.', 'sold-out'],
        ['Wide pleat trousers', 'Trousers', 18_900, 'bestseller', true, ['Black', 'Olive', 'Ecru'], '64% polyester, 34% viscose, 2% elastane', 'High-rise trousers with two deep front pleats and a full, straight leg.', ['XS']],
        ['Straight linen trousers', 'Trousers', 17_500, null, false, ['Ecru', 'Slate'], '100% European linen', 'A mid-rise, straight leg with a flat front and a half-elastic back.', 'in'],
        ['Tapered wool trousers', 'Trousers', 21_500, 'new', false, ['Black'], '98% wool, 2% elastane', 'A light tropical wool, tapered to the ankle with a pressed crease.', 'low'],
        ['Drawstring wide-leg trousers', 'Trousers', 15_900, null, false, ['Clay', 'Bone'], '55% linen, 45% cotton', 'An easy wide leg with a drawstring waist and deep pockets.', 'in'],
        ['Column midi skirt', 'Skirts', 16_500, null, false, ['Olive', 'Clay'], '100% cotton twill', 'A straight midi with a back slit and a narrow waistband.', 'in'],
        ['Bias satin skirt', 'Skirts', 18_500, 'new', true, ['Tobacco', 'Black'], '100% viscose satin', 'A bias-cut slip skirt that moves with you. Elastic at the back of the waist.', 'in'],
        ['Pleated maxi skirt', 'Skirts', 19_900, null, false, ['Slate'], '100% recycled polyester', 'Fine sunray pleats to the ankle, with a soft, wide waistband.', ['XL']],
        ['Linen A-line skirt', 'Skirts', 14_500, null, false, ['Ecru'], '100% European linen', 'A gentle A-line to the knee with side pockets and a hidden zip.', 'low'],
        ['Soft fold bag', 'Accessories', 21_500, 'bestseller', true, ['Black', 'Tobacco'], 'Full-grain leather', 'A slouched shoulder bag in soft leather that folds over to close.', 'in'],
        ['Silk square scarf', 'Accessories', 8_500, null, false, ['Bone', 'Clay'], '100% silk twill', 'A 90cm square with hand-rolled edges.', 'in'],
        ['Leather belt', 'Accessories', 6_900, null, false, ['Black', 'Tobacco'], 'Vegetable-tanned leather', 'A narrow belt with a plain brass buckle.', 'in'],
        ['Woven tote', 'Accessories', 12_500, 'new', false, ['Ecru'], 'Hand-woven palm leaf with cotton lining', 'A roomy tote woven by hand, with leather handles.', 'sold-out'],
    ];

    private const array COLLECTIONS = [
        'Linen season' => [
            'tone' => '#b9ab94',
            'ground' => 'sand',
            'story' => 'Linen from European mills, cut loose for heat and humidity. It creases, softens and keeps you cool.',
            'products' => ['Linen column dress', 'Oversized linen shirt', 'Straight linen trousers', 'Linen A-line skirt', 'Drawstring wide-leg trousers'],
        ],
        'The evening edit' => [
            'tone' => '#4a4039',
            'ground' => 'charcoal',
            'story' => 'Silk and satin cut on the bias, for warm evenings and late dinners.',
            'products' => ['Bias slip dress', 'Washed silk shirt', 'Bias satin skirt', 'Silk square scarf', 'Soft fold bag'],
        ],
        'Everyday essentials' => [
            'tone' => '#8d6a55',
            'ground' => 'beige',
            'story' => 'The pieces worn most: simple shapes in good cloth, made to be repeated.',
            'products' => ['Scoop knit top', 'Ribbed tank', 'Poplin camp shirt', 'Wide pleat trousers', 'Column midi skirt', 'Leather belt'],
        ],
    ];

    /**
     * Images waiting to be drawn and stored, so they render in one batch.
     *
     * @var list<array{product: Product, colour: Colour, view: ImageView, alt: string, request: PlaceholderRequest}>
     */
    private array $pendingImages = [];

    public function __construct(private readonly StoreProductImage $storeImage) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demonstration catalogue uses placeholder photographs and must not be seeded in production.');
        }

        $categories = $this->categories();
        $colours = $this->colours();

        foreach (self::PRODUCTS as $index => [$name, $category, $price, $label, $featured, $productColours, $fabric, $description, $stock]) {
            $this->product(
                index: $index,
                name: $name,
                category: $categories[$category],
                price: $price,
                label: $label === null ? null : ProductLabel::from($label),
                featured: $featured,
                colours: array_map(fn (string $colour): Colour => $colours[$colour], $productColours),
                fabric: $fabric,
                description: $description,
                stock: $stock,
            );
        }

        $renderer = $this->renderer();
        $this->storePendingImages($renderer);
        $this->collections($renderer);
    }

    private function renderer(): PlaceholderRenderer
    {
        if (app()->bound(PlaceholderRenderer::class)) {
            return app(PlaceholderRenderer::class);
        }

        return IllustratedPlaceholders::available() ? new IllustratedPlaceholders : new BlockPlaceholders;
    }

    private function storePendingImages(PlaceholderRenderer $renderer): void
    {
        $paths = $renderer->render(array_map(fn (array $pending): PlaceholderRequest => $pending['request'], $this->pendingImages));

        foreach ($this->pendingImages as $index => $pending) {
            try {
                $this->storeImage->handle(
                    product: $pending['product'],
                    path: $paths[$index],
                    view: $pending['view'],
                    colour: $pending['colour'],
                    alt: $pending['alt'],
                );
            } finally {
                @unlink($paths[$index]);
            }
        }

        $this->pendingImages = [];
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        $categories = [];

        foreach (self::CATEGORIES as $position => $name) {
            $categories[$name] = Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'position' => $position, 'is_visible' => true],
            );
        }

        return $categories;
    }

    /** @return array<string, Colour> */
    private function colours(): array
    {
        $colours = [];

        foreach (self::COLOURS as $name => $hex) {
            $colours[$name] = Colour::query()->updateOrCreate(['name' => $name], ['hex' => $hex]);
        }

        return $colours;
    }

    /**
     * @param  list<Colour>  $colours
     * @param  'in'|'low'|'sold-out'|list<string>  $stock
     */
    private function product(
        int $index,
        string $name,
        Category $category,
        int $price,
        ?ProductLabel $label,
        bool $featured,
        array $colours,
        string $fabric,
        string $description,
        string|array $stock,
    ): void {
        $slug = Str::slug($name);

        if (Product::withTrashed()->where('slug', $slug)->exists()) {
            return;
        }

        $product = new Product([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'information' => 'Designed in Colombo. Model is 175cm and wears size S.',
            'fabric' => $fabric,
            'care' => str_contains(strtolower($fabric), 'silk') || str_contains(strtolower($fabric), 'satin') ? self::CARE_DELICATE : self::CARE_WOVEN,
            'label' => $label,
            'is_featured' => $featured,
            // Newest first in the order listed, a day apart.
            'published_at' => now()->subDays($index + 1),
        ]);
        $product->forceFill([
            'price_lkr' => $price,
            'status' => ProductStatus::Published,
            'sold_count' => $label === ProductLabel::Bestseller ? 120 - $index : 10 + ($index * 3) % 40,
        ])->save();

        $sizes = $category->slug === 'accessories' ? [Size::OneSize] : Size::clothing();

        foreach ($colours as $colour) {
            foreach ($sizes as $size) {
                $variant = new ProductVariant([
                    'product_id' => $product->id,
                    'colour_id' => $colour->id,
                    'size' => $size,
                    'sku' => sprintf('LF-%04d-%s-%s', $product->id, strtoupper(substr($colour->name, 0, 3)), $size->code()),
                ]);
                $variant->forceFill(['stock' => $this->stockFor($stock, $size)])->save();
            }

            $garment = self::GARMENT_OVERRIDES[$name] ?? self::GARMENTS[$category->name];

            foreach (ImageView::cases() as $view) {
                $this->pendingImages[] = [
                    'product' => $product,
                    'colour' => $colour,
                    'view' => $view,
                    'alt' => "{$name} in {$colour->name}, {$view->label()} view",
                    'request' => PlaceholderRequest::product($garment, $view->value, $colour->hex),
                ];
            }
        }
    }

    /** @param  'in'|'low'|'sold-out'|list<string>  $stock */
    private function stockFor(string|array $stock, Size $size): int
    {
        return match (true) {
            $stock === 'sold-out' => 0,
            is_array($stock) => in_array($size->value, $stock, true) ? 0 : 6,
            $stock === 'low' => $size === Size::M ? 2 : 6,
            default => 6,
        };
    }

    private function collections(PlaceholderRenderer $renderer): void
    {
        $heroes = $renderer->render(array_values(array_map(
            fn (array $collection): PlaceholderRequest => PlaceholderRequest::drape($collection['tone'], $collection['ground']),
            self::COLLECTIONS,
        )));
        $disk = Storage::disk((string) config('store.image_disk'));
        $position = 0;

        foreach (self::COLLECTIONS as $name => ['story' => $story, 'products' => $names]) {
            $slug = Str::slug($name);
            $hero = "collections/{$slug}.jpg";
            $file = $heroes[$position];
            $disk->put($hero, (string) file_get_contents($file));
            @unlink($file);

            $collection = Collection::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'story' => $story, 'hero_path' => $hero, 'position' => $position++, 'is_visible' => true],
            );

            $ids = Product::query()->whereIn('name', $names)->pluck('id', 'name');
            $attach = [];

            foreach ($names as $order => $productName) {
                if (isset($ids[$productName])) {
                    $attach[$ids[$productName]] = ['position' => $order];
                }
            }

            $collection->products()->sync($attach);
        }
    }
}
