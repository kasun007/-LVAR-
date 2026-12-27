<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalogue\Actions\StoreProductImage;
use App\Domain\Catalogue\Enums\ImageView;
use App\Domain\Catalogue\Enums\ProductLabel;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Domain\Settings\SiteSettings;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductVariant;
use Closure;
use Database\Seeders\Support\PhotoCropper;
use Database\Seeders\Support\PlaceholderRenderer;
use Database\Seeders\Support\PlaceholderRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * A demonstration catalogue: 24 products over the six categories, three of
 * them sold out, and three collections with header images. Refuses to run in
 * production, where the client's own products and photographs go.
 *
 * Photographs are free Unsplash images in database/seeders/photos (see
 * CREDITS.md there), cut to 3:4 with a close crop for the detail view. Stock
 * photography has no back views, so products have a front photograph and a
 * detail, plus a second front where the shoot had one.
 *
 * Tests bind a PlaceholderRenderer, which swaps the photographs for flat
 * colour blocks to keep them fast.
 */
class CatalogueSeeder extends Seeder
{
    private const string PHOTOS = __DIR__.'/photos';

    private const array CATEGORIES = ['Dresses', 'Tops', 'Shirts', 'Trousers', 'Skirts', 'Accessories'];

    private const array COLOURS = [
        'Black' => '#1f1d1c',
        'Ink' => '#2b2a3a',
        'Cornflower' => '#4f74a6',
        'Cream' => '#ece6da',
        'White' => '#f6f4ef',
        'Ivory' => '#efe9dc',
        'Mustard' => '#c39a3c',
        'Navy stripe' => '#3a4560',
        'Coral print' => '#d9785b',
        'Oat' => '#d8cbb5',
        'Multi stripe' => '#c96f5a',
        'Forest' => '#2f4a3a',
        'Tan' => '#a0643a',
        'Espresso' => '#3d2b24',
        'Natural' => '#c9a875',
        'Plum' => '#5a2a5e',
    ];

    private const string CARE_WOVEN = 'Machine wash cold on a gentle cycle. Dry flat in the shade. Cool iron on the reverse.';

    private const string CARE_DELICATE = 'Hand wash cold or dry clean. Do not wring. Steam to release creases.';

    /**
     * name, category, price, label, featured, colour, fabric, description,
     * stock ('in' | 'low' | 'sold-out' | sizes that have sold out),
     * front photographs [Unsplash ID, focus x, focus y], detail focus [x, y].
     */
    private const array PRODUCTS = [
        ['Oversized linen shirt', 'Shirts', 7_900, 'bestseller', true, 'White', '100% linen', 'Cut long and wide, with a mandarin collar and sleeves that roll to the elbow.', 'in', [['4vXy06iLTO8', 0.5, 0.42], ['uMtZq8Tjid4', 0.5, 0.6]], [0.5, 0.6]],
        ['Soft drape blouse', 'Shirts', 7_500, null, false, 'Ivory', '100% viscose', 'A fluid ivory blouse with a relaxed neckline that falls softly from the shoulder.', 'low', [['CqarAUIIQAA', 0.5, 0.45]], [0.6, 0.75]],
        ['Woven leather tote', 'Accessories', 14_500, 'bestseller', true, 'Tan', 'Woven full-grain leather with a metal chain', 'A large tan tote of woven leather strips, carried by a gold-tone chain.', 'in', [['tcVH_BwHtrc', 0.5, 0.5]], [0.48, 0.42]],
        ['Sleeveless linen blouse', 'Tops', 5_500, 'bestseller', true, 'White', '100% linen', 'An airy white linen blouse with a split neck and a loose, easy body.', 'in', [['QpvMdWqFe1s', 0.6, 0.5]], [0.68, 0.52]],
        ['Satin slip maxi dress', 'Dresses', 14_900, 'new', false, 'Black', '100% viscose satin', 'A bias-cut slip to the ankle with fine straps. The satin catches the light as it moves.', 'in', [['D-bP1bHCvC0', 0.5, 0.5]], [0.5, 0.6]],
        ['Satin button midi dress', 'Dresses', 12_900, null, false, 'Ink', '100% viscose satin', 'A sleeveless midi in deep ink satin, buttoned down the front, with a soft A-line skirt.', 'low', [['U0LRHpnrwg4', 0.5, 0.45]], [0.45, 0.6]],
        ['Satin wrap dress', 'Dresses', 13_500, 'bestseller', false, 'Cornflower', '100% polyester satin', 'A long-sleeved wrap in cornflower satin, tied at the waist and loose through the body.', 'in', [['AX-7NFFrOZo', 0.5, 0.45]], [0.5, 0.55]],
        ['Button-front sleeveless dress', 'Dresses', 9_900, null, true, 'Cream', '100% cotton', 'A cream sleeveless dress with a round neck and small buttons from neck to waist.', 'in', [['4nlNvrNk9Ec', 0.5, 0.45]], [0.55, 0.55]],
        ['Peplum top', 'Tops', 5_900, 'new', false, 'Cream', '100% cotton', 'Short puffed sleeves and a gathered peplum that flares just above the hip.', 'in', [['AY3RCM6Caf0', 0.5, 0.45]], [0.5, 0.6]],
        ['Puff-sleeve blouse', 'Tops', 6_500, null, false, 'Mustard', '100% cotton voile', 'A mustard blouse with gathered puff sleeves and a soft collar.', 'sold-out', [['Q__CFbd3Jeo', 0.5, 0.5]], [0.47, 0.6]],
        ['Striped long-sleeve top', 'Tops', 4_500, null, false, 'Navy stripe', '100% cotton jersey', 'A fine navy and white stripe with a wide boat neck and long sleeves.', ['XS', 'S'], [['ZD4cpHdg4eg', 0.5, 0.45]], [0.5, 0.78]],
        ['Relaxed cotton shirt', 'Shirts', 6_900, 'new', false, 'White', '100% cotton poplin', 'A crisp white shirt cut loose, to wear open over a vest or buttoned and tucked.', 'in', [['x9TByYwqbZ0', 0.5, 0.42]], [0.35, 0.5]],
        ['Printed tunic shirt', 'Shirts', 8_500, null, false, 'Coral print', '100% cotton', 'A long buttoned tunic in a bold coral and teal print. Wear it with the matching trousers or alone.', 'in', [['f_9EmLmQYCE', 0.5, 0.55]], [0.5, 0.42]],
        ['Tailored wide-leg trousers', 'Trousers', 9_900, 'bestseller', true, 'Black', '64% polyester, 34% viscose, 2% elastane', 'High-rise black trousers with front pleats and a full leg that falls to the floor.', ['XS'], [['9E7s5oyDmxg', 0.5, 0.5]], [0.5, 0.68]],
        ['Wide-leg knit trousers', 'Trousers', 8_900, null, false, 'Oat', '70% viscose, 30% polyamide knit', 'Soft knitted trousers in oat with an elastic waist and a wide, swinging leg.', 'sold-out', [['jJEb8_zzr6o', 0.5, 0.5]], [0.55, 0.78]],
        ['Cropped cotton trousers', 'Trousers', 6_900, 'new', false, 'Mustard', '98% cotton, 2% elastane', 'High-waisted mustard trousers with a pressed crease, cropped above the ankle.', 'in', [['VfMYOyPCWi0', 0.5, 0.42]], [0.5, 0.35]],
        ['Striped wide-leg trousers', 'Trousers', 8_500, null, false, 'Multi stripe', '100% cotton', 'Wide trousers in a bright vertical stripe of coral, blue and gold.', 'low', [['2TVr__2eMbM', 0.5, 0.5]], [0.5, 0.82]],
        ['A-line jersey skirt', 'Skirts', 4_900, null, false, 'Black', '95% viscose, 5% elastane jersey', 'A black skirt that skims the hip and flares to just above the knee.', 'in', [['O8wizgLm8iE', 0.5, 0.5]], [0.5, 0.56]],
        ['Pleated stripe maxi skirt', 'Skirts', 8_900, 'new', true, 'Multi stripe', '100% polyester', 'Fine pleats in a wide stripe of yellow, blue, green and red, falling to the ankle.', 'in', [['D3z2GA4A-Lg', 0.5, 0.55]], [0.5, 0.72]],
        ['Long forest skirt', 'Skirts', 7_900, null, false, 'Forest', '100% viscose', 'A deep green skirt that falls straight to the ankle with a soft, heavy drape.', ['XL'], [['iG8DHxngQes', 0.52, 0.55]], [0.52, 0.78]],
        ['Ribbed knit skirt', 'Skirts', 5_900, null, false, 'Oat', '80% cotton, 20% polyamide', 'A close-ribbed knit skirt in oat with a wide waistband.', 'low', [['NyqI1um7d1Q', 0.55, 0.55]], [0.62, 0.75]],
        ['Leather shoulder bag', 'Accessories', 12_900, null, false, 'Espresso', 'Full-grain leather', 'A compact espresso shoulder bag with a curved top and a tab fastening.', 'sold-out', [['_doTxp9AS4w', 0.4, 0.5]], [0.42, 0.55]],
        ['Straw market bag', 'Accessories', 5_900, 'new', false, 'Natural', 'Hand-woven straw with leather handles', 'A roomy market bag woven by hand, with long handles for the shoulder.', 'in', [['9I9Z2ERwD5o', 0.6, 0.45]], [0.65, 0.45]],
        ['Printed silk scarf', 'Accessories', 4_900, null, false, 'Plum', '100% silk twill', 'A plum silk scarf printed with gold chains and shells.', 'in', [['JGl6nH5XhMU', 0.5, 0.5]], [0.5, 0.5]],
    ];

    /** The home page campaign image and brand story image (HOME-1, HOME-4). */
    private const array HOME = [
        'home_hero' => ['photo' => ['D-ffz2ycivY', 0.5, 0.5], 'aspect' => 3 / 2, 'path' => 'site/home-hero.jpg', 'alt' => 'A model in a floral gown and a white fur stole, seated against a painted backdrop'],
        'home_story' => ['photo' => ['pkOSF1frs1g', 0.5, 0.55], 'aspect' => 1.0, 'path' => 'site/home-story.jpg', 'alt' => 'Garments hanging in a bright, minimal shop'],
    ];

    private const array COLLECTIONS = [
        'The linen edit' => [
            'photo' => ['pt3EBzQcxP0', 0.5, 0.45],
            'story' => 'Light cloth in pale, natural colours: cut loose and easy to wear through the heat of the day.',
            'products' => ['Sleeveless linen blouse', 'Oversized linen shirt', 'Relaxed cotton shirt', 'Button-front sleeveless dress', 'Peplum top', 'Wide-leg knit trousers'],
        ],
        'Office hours' => [
            'photo' => ['uEDvD3dmSNk', 0.5, 0.5],
            'story' => 'Pieces that hold their shape from the morning meeting to the evening drive home.',
            'products' => ['Tailored wide-leg trousers', 'Soft drape blouse', 'Satin button midi dress', 'A-line jersey skirt', 'Leather shoulder bag', 'Striped long-sleeve top'],
        ],
        'Coast weekend' => [
            'photo' => ['uQtRtfFF4Qk', 0.5, 0.5],
            'story' => 'Colour, print and satin for a few days by the sea.',
            'products' => ['Satin slip maxi dress', 'Satin wrap dress', 'Printed tunic shirt', 'Pleated stripe maxi skirt', 'Striped wide-leg trousers', 'Straw market bag', 'Printed silk scarf'],
        ],
    ];

    /**
     * Images to store once every product exists.
     *
     * @var list<array{product: Product, colour: Colour, view: ImageView, alt: string, make: Closure(): string}>
     */
    private array $pendingImages = [];

    public function __construct(
        private readonly StoreProductImage $storeImage,
        private readonly PhotoCropper $cropper,
        private readonly SiteSettings $settings,
    ) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demonstration catalogue uses sample photographs and must not be seeded in production.');
        }

        $categories = $this->categories();
        $colours = $this->colours();

        foreach (self::PRODUCTS as $index => [$name, $category, $price, $label, $featured, $colour, $fabric, $description, $stock, $photos, $detail]) {
            $this->product(
                index: $index,
                name: $name,
                category: $categories[$category],
                price: $price,
                label: $label === null ? null : ProductLabel::from($label),
                featured: $featured,
                colour: $colours[$colour],
                fabric: $fabric,
                description: $description,
                stock: $stock,
                photos: $photos,
                detail: $detail,
            );
        }

        $this->storePendingImages();
        $this->collections();
        $this->homeImages();
    }

    private function homeImages(): void
    {
        $disk = Storage::disk((string) config('store.image_disk'));
        $placeholders = $this->placeholders();

        foreach (self::HOME as $key => ['photo' => [$id, $x, $y], 'aspect' => $aspect, 'path' => $path, 'alt' => $alt]) {
            $file = $placeholders
                ? $placeholders->render([PlaceholderRequest::drape(self::COLOURS['Oat'], 'sand')])[0]
                : $this->cropper->crop($this->photo($id), $aspect, $x, $y);

            $disk->put($path, (string) file_get_contents($file));
            @unlink($file);

            $this->settings->put($key, ['path' => $path, 'alt' => $alt]);
        }
    }

    /** Flat blocks instead of photographs, when a test asks for them. */
    private function placeholders(): ?PlaceholderRenderer
    {
        return app()->bound(PlaceholderRenderer::class) ? app(PlaceholderRenderer::class) : null;
    }

    private function photo(string $id): string
    {
        $path = self::PHOTOS."/{$id}.jpg";

        if (! is_file($path)) {
            throw new RuntimeException("The sample photograph {$id}.jpg is missing from database/seeders/photos.");
        }

        return $path;
    }

    private function storePendingImages(): void
    {
        foreach ($this->pendingImages as $pending) {
            $path = ($pending['make'])();

            try {
                $this->storeImage->handle(
                    product: $pending['product'],
                    path: $path,
                    view: $pending['view'],
                    colour: $pending['colour'],
                    alt: $pending['alt'],
                );
            } finally {
                @unlink($path);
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
     * @param  'in'|'low'|'sold-out'|list<string>  $stock
     * @param  list<array{0: string, 1: float, 2: float}>  $photos
     * @param  array{0: float, 1: float}  $detail
     */
    private function product(
        int $index,
        string $name,
        Category $category,
        int $price,
        ?ProductLabel $label,
        bool $featured,
        Colour $colour,
        string $fabric,
        string $description,
        string|array $stock,
        array $photos,
        array $detail,
    ): void {
        $slug = Str::slug($name);

        if (Product::withTrashed()->where('slug', $slug)->exists()) {
            return;
        }

        $delicate = str_contains(strtolower($fabric), 'silk') || str_contains(strtolower($fabric), 'satin');

        $product = new Product([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'information' => 'Designed in Colombo.',
            'fabric' => $fabric,
            'care' => $delicate ? self::CARE_DELICATE : self::CARE_WOVEN,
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

        foreach ($sizes as $size) {
            $variant = new ProductVariant([
                'product_id' => $product->id,
                'colour_id' => $colour->id,
                'size' => $size,
                'sku' => sprintf('LF-%04d-%s-%s', $product->id, strtoupper(substr(Str::slug($colour->name, ''), 0, 3)), $size->code()),
            ]);
            $variant->forceFill(['stock' => $this->stockFor($stock, $size)])->save();
        }

        $this->queueImages($product, $name, $colour, $photos, $detail);
    }

    /**
     * @param  list<array{0: string, 1: float, 2: float}>  $photos
     * @param  array{0: float, 1: float}  $detail
     */
    private function queueImages(Product $product, string $name, Colour $colour, array $photos, array $detail): void
    {
        $placeholders = $this->placeholders();
        $images = [];

        foreach ($photos as [$id, $x, $y]) {
            $images[] = [ImageView::Front, $placeholders
                ? fn (): string => $placeholders->render([PlaceholderRequest::product('dress', 'front', $colour->hex)])[0]
                : fn (): string => $this->cropper->crop($this->photo($id), PhotoCropper::PRODUCT, $x, $y)];
        }

        [$mainPhoto] = $photos[0];
        $images[] = [ImageView::Detail, $placeholders
            ? fn (): string => $placeholders->render([PlaceholderRequest::product('cloth', 'detail', $colour->hex)])[0]
            : fn (): string => $this->cropper->crop($this->photo($mainPhoto), PhotoCropper::PRODUCT, $detail[0], $detail[1], zoom: 0.5, minWidth: 600)];

        foreach ($images as [$view, $make]) {
            $this->pendingImages[] = [
                'product' => $product,
                'colour' => $colour,
                'view' => $view,
                'alt' => $view === ImageView::Detail ? "{$name} in {$colour->name}, close view of the fabric" : "{$name} in {$colour->name}",
                'make' => $make,
            ];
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

    private function collections(): void
    {
        $disk = Storage::disk((string) config('store.image_disk'));
        $placeholders = $this->placeholders();
        $position = 0;

        foreach (self::COLLECTIONS as $name => ['photo' => [$id, $x, $y], 'story' => $story, 'products' => $names]) {
            $slug = Str::slug($name);
            $hero = "collections/{$slug}.jpg";
            $file = $placeholders
                ? $placeholders->render([PlaceholderRequest::drape(self::COLOURS['Oat'], 'sand')])[0]
                : $this->cropper->crop($this->photo($id), PhotoCropper::HEADER, $x, $y);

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
