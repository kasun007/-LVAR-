<?php

declare(strict_types=1);

use App\Domain\Bag\Actions\MergeGuestBag;
use App\Domain\Bag\Data\Shopper;
use App\Domain\Catalogue\Enums\ProductStatus;
use App\Domain\Catalogue\Enums\Size;
use App\Http\Middleware\IdentifyShopper;
use App\Models\Bag;
use App\Models\BagItem;
use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\WishlistItem;
use Inertia\Testing\AssertableInertia as Assert;

const GUEST = 'guest-token-0000000000000000000000000000';

function stockedVariant(int $stock = 5, int $price = 13_500, string $name = 'Satin wrap dress', Size $size = Size::M): ProductVariant
{
    $product = Product::factory()->published()->priced($price)->create(['name' => $name]);

    return ProductVariant::factory()
        ->for($product)
        ->for(Colour::query()->firstOrCreate(['name' => 'Cornflower'], ['hex' => '#4f74a6']))
        ->size($size)
        ->withStock($stock)
        ->create();
}

/** Requests as a visitor with a known guest token in their cookie. */
function asGuest(): Tests\TestCase
{
    return test()->withCookie(IdentifyShopper::COOKIE, GUEST);
}

function guestBag(): ?Bag
{
    return Bag::query()->where('guest_token', GUEST)->first();
}

it('gives a visitor a guest token cookie that lasts 60 days', function (): void {
    $response = $this->get(route('home'));

    $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === IdentifyShopper::COOKIE);

    expect($cookie)->not->toBeNull()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(59)->getTimestamp());
});

it('CAT-4 puts the chosen size in the bag', function (): void {
    $variant = stockedVariant();

    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id])->assertRedirect();

    expect(guestBag()?->items()->first())
        ->product_variant_id->toBe($variant->id)
        ->quantity->toBe(1);
});

it('PDP-5 refuses to add without a size, with a clear message', function (): void {
    asGuest()->post(route('bag.items.store'), [])
        ->assertSessionHasErrors(['variant_id' => 'Choose a size to add this to your bag.']);
});

it('adds to the quantity when the same size is added again', function (): void {
    $variant = stockedVariant();

    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id, 'quantity' => 1]);

    expect(guestBag()?->items()->sole()->quantity)->toBe(3);
});

it('never holds more than the stock, and says so', function (): void {
    $variant = stockedVariant(stock: 2);

    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id, 'quantity' => 5])
        ->assertInertiaFlash('toast.message', "Only 2 left in size M. We've updated your bag.");

    expect(guestBag()?->items()->sole()->quantity)->toBe(2);
});

it('refuses a sold-out size', function (): void {
    $variant = stockedVariant(stock: 0);

    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id])
        ->assertInertiaFlash('toast.message', 'Size M has just sold out. Choose another size.');

    expect(guestBag()?->items()->count() ?? 0)->toBe(0);
});

it('refuses a product that is no longer on sale', function (): void {
    $variant = stockedVariant();
    $variant->product->forceFill(['status' => ProductStatus::Draft])->save();

    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id])
        ->assertInertiaFlash('toast.message', 'This piece is no longer available.');
});

it('BAG-6 names the product, colour and size when added', function (): void {
    $variant = stockedVariant(name: 'Satin wrap dress');

    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id])
        ->assertInertiaFlash('added.name', 'Satin wrap dress')
        ->assertInertiaFlash('added.colour', 'Cornflower')
        ->assertInertiaFlash('added.size', 'M');
});

it('NAV-3 and BAG-3 share the bag lines, count and totals with every page', function (): void {
    asGuest()->post(route('bag.items.store'), ['variant_id' => stockedVariant(price: 24_500)->id]);
    asGuest()->post(route('bag.items.store'), ['variant_id' => stockedVariant(price: 18_900, name: 'Wide trousers')->id, 'quantity' => 2]);

    asGuest()->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('bag.count', 3)
        ->where('bag.subtotalFormatted', 'LKR 62,300')
        ->where('bag.totalFormatted', 'LKR 62,300')
        ->where('bag.shippingFormatted', null)
        ->has('bag.lines', 2)
        ->where('bag.lines.1.name', 'Wide trousers')
        ->where('bag.lines.1.size', 'M')
        ->where('bag.lines.1.colour', 'Cornflower')
        ->where('bag.lines.1.unitPriceFormatted', 'LKR 18,900')
        ->where('bag.lines.1.totalFormatted', 'LKR 37,800'));
});

it('BAG-3 prices the bag from the product today, not from the browser', function (): void {
    $variant = stockedVariant(price: 10_000);
    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id, 'price' => 1]);

    $variant->product->forceFill(['price_lkr' => 12_000])->save();

    asGuest()->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('bag.subtotal', 12_000));
});

it('leaves lines that have sold out out of the totals', function (): void {
    $variant = stockedVariant(price: 10_000);
    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id]);
    $variant->forceFill(['stock' => 0])->save();

    asGuest()->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('bag.lines.0.available', false)
        ->where('bag.subtotal', 0));
});

it('BAG-3 changes a quantity within the stock', function (): void {
    $variant = stockedVariant(stock: 3);
    asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id]);
    $item = guestBag()?->items()->sole();

    asGuest()->patch(route('bag.items.update', $item), ['quantity' => 3]);
    expect($item?->fresh()?->quantity)->toBe(3);

    asGuest()->patch(route('bag.items.update', $item), ['quantity' => 9])
        ->assertInertiaFlash('toast.message', "Only 3 left in size M. We've updated your bag.");
    expect($item?->fresh()?->quantity)->toBe(3);
});

it('BAG-2 removes a line', function (): void {
    asGuest()->post(route('bag.items.store'), ['variant_id' => stockedVariant()->id]);
    $item = guestBag()?->items()->sole();

    asGuest()->delete(route('bag.items.destroy', $item))->assertRedirect();

    expect(BagItem::query()->count())->toBe(0);
});

it('cannot change or remove a line in someone else’s bag', function (string $method): void {
    $theirs = Bag::query()->create(['guest_token' => 'someone-else']);
    $item = BagItem::query()->create(['bag_id' => $theirs->id, 'product_variant_id' => stockedVariant()->id, 'quantity' => 1]);

    $response = $method === 'patch'
        ? asGuest()->patch(route('bag.items.update', $item), ['quantity' => 2])
        : asGuest()->delete(route('bag.items.destroy', $item));

    $response->assertNotFound();
    expect($item->fresh()?->quantity)->toBe(1);
})->with(['patch', 'delete']);

it('BAG-5 keeps the bag between visits', function (): void {
    asGuest()->post(route('bag.items.store'), ['variant_id' => stockedVariant()->id]);

    // A new session with the same cookie, as after reopening the browser.
    $this->flushSession();

    asGuest()->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('bag.count', 1));
});

it('keeps a signed-in shopper’s bag with their account', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('bag.items.store'), ['variant_id' => stockedVariant()->id]);

    expect(Bag::query()->where('user_id', $user->id)->sole()->items()->count())->toBe(1);
});

it('merges the guest bag on sign-in, adding quantities and stopping at the stock', function (): void {
    $user = User::factory()->create();
    $shared = stockedVariant(stock: 4);
    $guestOnly = stockedVariant(name: 'Linen shirt');
    $soldOut = stockedVariant(stock: 1, name: 'Belt');

    $mine = Bag::query()->create(['user_id' => $user->id]);
    BagItem::query()->create(['bag_id' => $mine->id, 'product_variant_id' => $shared->id, 'quantity' => 3]);

    $guest = Bag::query()->create(['guest_token' => GUEST]);
    BagItem::query()->create(['bag_id' => $guest->id, 'product_variant_id' => $shared->id, 'quantity' => 2]);
    BagItem::query()->create(['bag_id' => $guest->id, 'product_variant_id' => $guestOnly->id, 'quantity' => 1]);
    BagItem::query()->create(['bag_id' => $guest->id, 'product_variant_id' => $soldOut->id, 'quantity' => 1]);
    $soldOut->forceFill(['stock' => 0])->save();

    app(MergeGuestBag::class)->handle(GUEST, $user->id);

    $quantities = $mine->items()->pluck('quantity', 'product_variant_id')->all();

    expect($quantities)->toBe([$shared->id => 4, $guestOnly->id => 1])
        ->and(Bag::query()->where('guest_token', GUEST)->exists())->toBeFalse();
});

it('merges the guest bag when the visitor signs in through the form', function (): void {
    $user = User::factory()->create();
    asGuest()->post(route('bag.items.store'), ['variant_id' => stockedVariant()->id]);

    asGuest()->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();

    expect(Bag::query()->where('user_id', $user->id)->sole()->items()->count())->toBe(1)
        ->and(guestBag())->toBeNull();
});

it('CAT-5 saves a product to the wishlist, and a second press removes it', function (): void {
    $product = stockedVariant()->product;

    asGuest()->put(route('wishlist.update', $product->id))->assertRedirect();
    asGuest()->put(route('wishlist.update', $product->id));
    asGuest()->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('wishlist', [$product->id]));

    asGuest()->delete(route('wishlist.destroy', $product->id));
    asGuest()->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('wishlist', []));
});

it('PAGE-5 lists saved products that are still on sale', function (): void {
    $saved = stockedVariant(name: 'Satin wrap dress')->product;
    $gone = stockedVariant(name: 'Old piece')->product;
    asGuest()->put(route('wishlist.update', $saved->id));
    asGuest()->put(route('wishlist.update', $gone->id));
    $gone->forceFill(['status' => ProductStatus::Archived])->save();

    asGuest()->get(route('wishlist.index'))->assertInertia(fn (Assert $page) => $page
        ->component('storefront/wishlist')
        ->has('products', 1)
        ->where('products.0.name', 'Satin wrap dress'));
});

it('keeps the wishlist when the visitor signs in', function (): void {
    $user = User::factory()->create();
    $product = stockedVariant()->product;
    asGuest()->put(route('wishlist.update', $product->id));

    asGuest()->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    expect(WishlistItem::query()->where('user_id', $user->id)->pluck('product_id')->all())->toBe([$product->id]);
});

it('cannot save a product that is not on sale', function (): void {
    $product = stockedVariant()->product;
    $product->forceFill(['status' => ProductStatus::Draft])->save();

    asGuest()->put(route('wishlist.update', $product->id))
        ->assertInertiaFlash('toast.message', 'This piece is no longer available.');

    expect(WishlistItem::query()->count())->toBe(0);
});

it('keeps storefront pages within 15 queries with a full bag and wishlist', function (): void {
    foreach (range(1, 4) as $index) {
        $variant = stockedVariant(name: "Piece {$index}");
        asGuest()->post(route('bag.items.store'), ['variant_id' => $variant->id]);
        asGuest()->put(route('wishlist.update', $variant->product_id));
    }

    Illuminate\Support\Facades\DB::flushQueryLog();
    Illuminate\Support\Facades\DB::enableQueryLog();
    asGuest()->get(route('products.index'))->assertOk();

    expect(count(Illuminate\Support\Facades\DB::getQueryLog()))->toBeLessThanOrEqual(15);
});

it('builds a shopper from the account or the guest token', function (): void {
    expect(Shopper::guest('abc')->isGuest())->toBeTrue()
        ->and(Shopper::user(4)->isGuest())->toBeFalse();
});

it('refuses a shopper with neither an account nor a token', function (): void {
    new Shopper(null, '');
})->throws(InvalidArgumentException::class);
