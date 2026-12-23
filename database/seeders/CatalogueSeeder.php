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
        'Cream' => '#ece6da',
        'White' => '#f6f4ef',
        'Navy' => '#2f3a4c',
        'Rust' => '#9a5a3c',
        'Khaki' => '#a39672',
        'Sage' => '#8a9279',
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
        'Handloom cotton scarf' => 'cloth',
        'Woven leather belt' => 'cloth',
    ];

    private const string CARE_WOVEN = 'Machine wash cold on a gentle cycle. Dry flat in the shade. Cool iron on the reverse.';

    private const string CARE_DELICATE = 'Hand wash cold or dry clean. Do not wring. Steam to release creases.';

    /**
     * name, category, price, label, featured, colours, fabric, description,
     * stock: 'in' | 'sold-out' | list of sizes that have sold out | 'low'
     */
    private const array PRODUCTS = [
        ['Linen shift dress', 'Dresses', 8_900, 'new', true, ['Sage', 'Cream', 'Black'], '100% linen', 'A straight shift that skims the body, with a round neck and side pockets. Falls just below the knee.', 'in'],
        ['Linen shirt dress', 'Dresses', 9_900, 'bestseller', true, ['Cream', 'Navy'], '100% linen', 'A long shirt dress with a soft collar, a tie belt and buttons to the hem.', 'low'],
        ['Swing midi dress', 'Dresses', 9_500, null, false, ['Rust', 'Black'], '55% linen, 45% viscose', 'Sleeveless, with a fitted bodice and a full skirt that moves as you walk.', 'in'],
        ['Wrap work dress', 'Dresses', 11_900, null, false, ['Navy', 'Black'], '100% viscose crepe', 'A true wrap in a weighty crepe that resists creases, with sleeves to the elbow.', 'sold-out'],
        ['Sleeveless linen top', 'Tops', 4_900, 'new', false, ['Cream', 'Black', 'Rust'], '100% linen', 'A button-front top with a small collar and a straight hem. Cool through the afternoon heat.', 'in'],
        ['V-neck linen top', 'Tops', 5_500, 'bestseller', false, ['Sage', 'Cream'], '100% linen', 'A loose V-neck with dropped shoulders and short sleeves.', 'in'],
        ['Ribbed cotton tank', 'Tops', 3_900, null, false, ['Black', 'Cream'], '95% cotton, 5% elastane', 'A close-ribbed tank with a high neck, made for layering.', 'low'],
        ['Cropped boxy tee', 'Tops', 3_500, null, false, ['Khaki', 'Cream'], '100% cotton jersey', 'A heavy cotton tee, cropped and boxy, with dropped shoulders.', ['XS', 'S']],
        ['Oversized linen shirt', 'Shirts', 7_900, 'bestseller', true, ['Cream', 'Navy'], '100% linen', 'Cut long and wide, with one chest pocket and a curved hem.', 'in'],
        ['Classic white shirt', 'Shirts', 6_900, 'new', false, ['White'], '100% cotton poplin', 'A crisp poplin shirt with a narrow collar and a pleat at the back. Tucks in or wears open.', 'in'],
        ['Striped camp shirt', 'Shirts', 6_500, null, false, ['Navy', 'Rust'], '100% cotton seersucker', 'A short-sleeved shirt with an open collar, in a fine stripe that stands away from the skin.', 'in'],
        ['Utility linen shirt', 'Shirts', 8_500, null, false, ['Khaki'], '100% linen', 'Two buttoned chest pockets, a belted waist and sleeves that roll and fasten.', 'sold-out'],
        ['Drawcord wide-leg trousers', 'Trousers', 8_900, 'bestseller', true, ['Cream', 'Black', 'Khaki'], '100% linen', 'A high-rise wide leg with a drawcord waist and deep side pockets.', ['XS']],
        ['Tailored work trousers', 'Trousers', 9_900, 'new', false, ['Black', 'Navy'], '64% polyester, 34% viscose, 2% elastane', 'A pressed straight leg with a flat front and belt loops, made to last a full working day.', 'low'],
        ['Linen culottes', 'Trousers', 7_500, null, false, ['Sage', 'Rust'], '100% linen', 'Cropped above the ankle, with a wide leg and an elastic back waist.', 'in'],
        ['Cotton cargo trousers', 'Trousers', 8_500, null, false, ['Khaki', 'Black'], '100% cotton twill', 'Relaxed cargos with flap pockets and hems that tie to adjust.', 'in'],
        ['Linen midi skirt', 'Skirts', 6_900, null, false, ['Cream', 'Sage'], '100% linen', 'An A-line midi with a flat waistband and a hidden side zip.', 'in'],
        ['Satin slip skirt', 'Skirts', 7_500, 'new', true, ['Rust', 'Black'], '100% viscose satin', 'Cut on the bias so it moves with you. Elastic at the back of the waist.', 'in'],
        ['Pencil work skirt', 'Skirts', 6_500, null, false, ['Navy', 'Black'], '96% polyester, 4% elastane crepe', 'A knee-length pencil skirt with a back slit and a full lining.', ['XL']],
        ['Tiered maxi skirt', 'Skirts', 7_900, null, false, ['Rust'], '100% cotton voile', 'Three soft tiers to the ankle in a light, airy voile.', 'low'],
        ['Woven straw bag', 'Accessories', 6_500, 'bestseller', true, ['Cream'], 'Hand-woven straw with leather handles', 'A roomy bag woven by hand, big enough for a day out.', 'in'],
        ['Leather shoulder bag', 'Accessories', 12_900, null, false, ['Black', 'Rust'], 'Full-grain leather', 'A soft, slouched shoulder bag that folds over to close.', 'in'],
        ['Handloom cotton scarf', 'Accessories', 3_900, null, false, ['Cream', 'Sage'], '100% handloom cotton', 'A long scarf woven on a hand loom in Sri Lanka, with fringed ends.', 'in'],
        ['Woven leather belt', 'Accessories', 3_500, 'new', false, ['Black'], 'Plaited leather', 'A plaited leather belt that fastens at any point along its length.', 'sold-out'],
    ];

    private const array COLLECTIONS = [
        'The linen edit' => [
            'tone' => '#c9bea8',
            'ground' => 'sand',
            'story' => 'Linen for heat and humidity: cut loose, washed soft, and better with every wear.',
            'products' => ['Linen shift dress', 'Linen shirt dress', 'Sleeveless linen top', 'V-neck linen top', 'Oversized linen shirt', 'Drawcord wide-leg trousers', 'Linen culottes', 'Linen midi skirt'],
        ],
        'Office hours' => [
            'tone' => '#2f3a4c',
            'ground' => 'charcoal',
            'story' => 'Pieces that hold their shape from the morning meeting to the evening drive home.',
            'products' => ['Wrap work dress', 'Classic white shirt', 'Tailored work trousers', 'Pencil work skirt', 'Leather shoulder bag', 'Woven leather belt'],
        ],
        'Coast weekend' => [
            'tone' => '#9a5a3c',
            'ground' => 'beige',
            'story' => 'Light cloth and easy shapes for a few days by the sea.',
            'products' => ['Swing midi dress', 'Satin slip skirt', 'Tiered maxi skirt', 'Striped camp shirt', 'Woven straw bag', 'Handloom cotton scarf'],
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
