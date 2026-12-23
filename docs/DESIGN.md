# Design

How to build the store described in `REQUIREMENTS.md`.

## 1. Stack

| Part | Choice |
| --- | --- |
| Backend | Laravel 13 on PHP 8.4 or later |
| Frontend | React 19 with TypeScript in strict mode |
| Connection | Inertia 3, with server rendering on for storefront pages |
| Styling | Tailwind CSS 4 with the theme in `design-reference/theme.css` |
| Database | PostgreSQL, with the `pg_trgm` extension for search |
| Queue and cache | Redis in production, the database driver locally |
| Files | Local disk in development, S3-compatible storage in production |
| Payments | PayHere hosted checkout, and cash on delivery |
| Backend tests | Pest |
| Frontend tests | Vitest and React Testing Library |
| Full journeys | Playwright |
| Code quality | Larastan level 8, Pint, ESLint, Prettier |

Start from the official Laravel React starter kit: `laravel new`, then choose React and Pest. It brings sign-in, Inertia, TypeScript and Tailwind. Keep its shadcn/ui dialog, sheet, select and accordion for their keyboard behaviour, and restyle them completely.

Use current stable versions when installing. If one differs from this table, follow its official documentation and say so.

## 2. Structure

One Laravel application. Business rules sit in `app/Domain`, grouped by subject. They know nothing about HTTP, Inertia or React.

```text
app/
  Domain/
    Shared/      Money.php, Quantity.php
    Catalogue/   Actions, Queries, Data, Enums
    Bag/         Actions, Data, BagCalculator.php
    Orders/      Actions, Data, Enums/OrderStatus.php, Events
    Payments/    Contracts/PaymentGateway.php, Gateways, Data, PaymentManager.php
    Shipping/    Contracts/ShippingMethod.php, Methods, ShippingQuoter.php
    Reports/     Queries
  Http/
    Controllers/Storefront, Controllers/Admin, Controllers/Webhooks
    Requests/    one Form Request per write
    Resources/   shapes data for React
    Middleware/  EnsureAdmin.php, IdentifyShopper.php
  Models/  Policies/  Listeners/  Jobs/  Notifications/
resources/js/
  pages/         storefront, account, admin
  layouts/       StorefrontLayout, CheckoutLayout, AdminLayout
  components/    ui, product, bag, checkout, admin
  hooks/  lib/  types/
tests/
  Unit/  Feature/  Architecture/  Browser/
```

**A request goes one way:** route, middleware, Form Request, controller, Action or Query, Resource, Inertia page.

## 3. Design patterns

Use a pattern only where this table names it. Each one solves a problem this store really has.

| Pattern | Where | Why |
| --- | --- | --- |
| **Action** (one class, one job) | `AddToBag`, `PlaceOrder`, `TransitionOrder` | Rules are testable without HTTP, and reusable from jobs and commands |
| **Value object** | `Money`, `Quantity` | A wrong amount cannot be created |
| **Data object** (readonly) | `PlaceOrderData`, `BagTotals` | Typed input and output in place of loose arrays |
| **Strategy** | `PaymentGateway`, `ShippingMethod` | Add a payment or delivery method without touching checkout |
| **Adapter** | `PayHereGateway` | PayHere's field names stay in one class |
| **Factory** | `PaymentManager` | Picks the gateway from the order's payment method |
| **State machine** | `OrderStatus` enum | Impossible status changes are refused |
| **Query object** | `ProductListQuery`, `SalesReportQuery` | Filters and sorting stay out of controllers |
| **Observer**, through events | `OrderPlaced`, `OrderStatusChanged` | Emails and stock alerts do not slow or break checkout |
| **Policy** | `OrderPolicy`, `ProductPolicy` | One place decides who can see or change what |
| **Container and view** (React) | Pages pass props; components only draw | Components can be tested alone |
| **Custom hook** (React) | `useBag`, `useWishlist`, `useProductFilters` | Shared behaviour without repeated code |

**Avoid:** repositories around Eloquent, generic service classes such as `OrderService`, static helpers holding business rules, and a global state library. Inertia props and one small context for open drawers are enough.

### Key contracts

```php
final readonly class Money
{
    private function __construct(public int $rupees) {}

    public static function lkr(int $rupees): self
    {
        if ($rupees < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }

        return new self($rupees);
    }

    public function plus(self $other): self { return self::lkr($this->rupees + $other->rupees); }
    public function times(int $quantity): self { return self::lkr($this->rupees * $quantity); }
    public function equals(self $other): bool { return $this->rupees === $other->rupees; }
    public function format(): string { return 'LKR '.number_format($this->rupees); }
}
```

```php
interface PaymentGateway
{
    /** What the shopper does next: a redirect form, or nothing for cash on delivery. */
    public function start(Order $order, Payment $payment): PaymentStart;

    /** Verifies the signature first. Throws InvalidPaymentSignature. */
    public function readNotification(array $payload): PaymentNotification;
}

interface ShippingMethod
{
    public function code(): string;
    public function supports(District $district): bool;
    public function quote(District $district, Money $subtotal): ShippingQuote;
}
```

```php
enum OrderStatus: string
{
    case PaymentPending = 'payment_pending';
    case Placed = 'placed';
    case Confirmed = 'confirmed';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::PaymentPending => [self::Placed, self::Cancelled],
            self::Placed => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Packed, self::Cancelled],
            self::Packed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::Returned],
            self::Delivered => [self::Returned],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }
}
```

## 4. Database

All tables have `id` and timestamps unless noted. Money columns are `unsignedInteger` whole rupees and end in `_lkr`.

| Table | Columns | Rules |
| --- | --- | --- |
| `users` | name, email, phone, password, role | email unique; role is `customer` or `admin` |
| `categories` | name, slug, position, is_visible | slug unique |
| `collections` | name, slug, story, hero_path, position, is_visible | slug unique |
| `collection_product` | collection_id, product_id, position | pair unique, no id |
| `colours` | name, hex | name unique |
| `products` | category_id, name, slug, description, information, fabric, care, price_lkr, label, status, is_featured, sold_count, published_at, deleted_at | slug unique; label is `new`, `bestseller` or empty; status is `draft`, `published` or `archived` |
| `product_images` | product_id, colour_id, path, view, alt, position, width, height | view is `front`, `back` or `detail` |
| `product_variants` | product_id, colour_id, size, sku, stock | sku unique; product, colour and size unique together; `CHECK (stock >= 0)` |
| `bags` | user_id, guest_token, expires_at | each unique when present |
| `bag_items` | bag_id, product_variant_id, quantity | pair unique; `CHECK (quantity > 0)` |
| `wishlist_items` | user_id, guest_token, product_id | owner and product unique |
| `districts` | name, province | 25 rows, seeded |
| `cities` | district_id, name, postal_code | seeded |
| `shipping_rates` | district_id, method, price_lkr, min_days, max_days | district and method unique |
| `addresses` | user_id, name, phone, line_1, line_2, district_id, city_id | |
| `orders` | number, checkout_key, user_id, access_token, status, email, phone, name, line_1, line_2, district, city, shipping_method, subtotal_lkr, shipping_lkr, total_lkr, payment_method, placed_at | number and checkout_key unique; address copied as text |
| `order_items` | order_id, product_variant_id, name, colour, size, sku, unit_price_lkr, quantity | names and price copied at sale |
| `payments` | order_id, gateway, gateway_reference, amount_lkr, status, raw_payload, verified_at | gateway and reference unique together; status is `pending`, `paid`, `failed`, `cancelled`, `charged_back` or `needs_review`; payload has card fields removed |
| `order_events` | order_id, from_status, to_status, user_id, note | never edited or deleted |
| `site_settings` | key, value (json) | announcement and home hero |
| `pages` | slug, title, body | About, FAQ, Shipping & Returns |
| `contact_messages` | name, email, phone, message, read_at | |

**Indexes:** `products (status, published_at)`, `products (category_id, status)`, `orders (status, created_at)`, `orders (user_id)`, and a trigram index on `products.name`.

A product that has been sold is archived and never removed.

## 5. Critical flows

### Bag

The bag lives in the database for everyone, so it survives a closed browser. Visitors are recognised by a random `guest_token` in an encrypted, HTTP-only cookie that lasts 60 days. On sign-in, `MergeGuestBag` adds quantities together, caps them at stock and deletes the guest bag. The wishlist works the same way.

Bag count and totals are shared Inertia props, so every page shows the same numbers. The interface may update at once, but it always replaces its guess with the server's answer.

### Placing an order

`PlaceOrder` does all of this in one database transaction:

1. Load the bag. Refuse an empty one.
2. Lock the variants with `lockForUpdate()`, always in order of `id`, so two orders cannot block each other.
3. Check stock and that each product is still published. If not, throw `BagNoLongerAvailable` naming the items.
4. Read prices from the database and calculate the shipping quote and totals.
5. Compare with the total the shopper was shown. If it differs, stop and show the new total.
6. Create the order, its items, a payment and the first `order_events` row.
7. Reduce stock.
8. Empty the bag.

After the transaction commits, send `OrderPlaced`. Card orders start as `payment_pending`; cash on delivery starts as `placed`.

The checkout form carries a unique `checkout_key`. A second press with the same key returns the first order.

A guest reaches their confirmation page through the order number and `access_token`, never the number alone.

### Card payment with PayHere

Checked against PayHere's Checkout API page in December 2026. Read it again before going live: <https://support.payhere.lk/api-&-mobile-sdk/checkout-api>

1. Send the shopper to `https://www.payhere.lk/pay/checkout`, or `https://sandbox.payhere.lk/pay/checkout` when testing, with a form POST.
2. Amounts have two decimals and no commas: `number_format($rupees, 2, '.', '')`.
3. Create the hash on the server:

```text
UPPER(MD5(merchant_id + order_id + amount + currency + UPPER(MD5(merchant_secret))))
```

4. PayHere calls `notify_url`. Check its signature with `hash_equals()`:

```text
UPPER(MD5(merchant_id + order_id + payhere_amount + payhere_currency + status_code + UPPER(MD5(merchant_secret))))
```

5. Also check that the merchant, amount and currency match the payment on record.
6. Act on `status_code`:

| Code | Meaning | Do |
| --- | --- | --- |
| 2 | Success | Mark paid, move the order to `placed` |
| 0 | Pending | Keep waiting |
| -1, -2 | Cancelled, failed | Record it, let the shopper try again |
| -3 | Charged back | Record it and alert the admin; do not change status automatically |

- The return page carries no payment result. It reads the order from the database and shows "Confirming your payment" until the message arrives.
- The same message can arrive twice. Lock the payment row, and do nothing if it is already handled.
- Remove `card_holder_name`, `card_no` and `card_expiry` before saving or logging the message.
- The notify route is exempt from CSRF, because the signature protects it.
- PayHere cannot reach `localhost`. Use a tunnel or a staging site for manual tests, and signed sample messages in automated tests.

**Unpaid orders.** `CancelUnpaidOrders` runs every five minutes. It cancels `payment_pending` orders older than 30 minutes and returns their stock.

**Late payment.** If money arrives for a cancelled order, keep it cancelled, mark the payment `needs_review` and alert the admin to refund or fulfil it.

### Status changes

`TransitionOrder` locks the order, calls `canBecome()`, saves, writes `order_events` and sends `OrderStatusChanged`. Cancelling returns stock. Returning asks the admin whether to return stock.

### Catalogue

`ProductListQuery` takes a typed `ProductFilters` object made from the address, so `/clothing?category=dresses&sort=newest` can be shared.

| Sort | Order |
| --- | --- |
| Featured | is_featured first, then newest |
| Newest | published_at, newest first |
| Price | price_lkr, up or down |
| Bestselling | sold_count, highest first |

Always add `id` as the last sort so pages never repeat a product. Load 24 at a time. Load images, colours and variants in advance; fail tests on lazy loading with `Model::preventLazyLoading()`.

Search matches name, category, colour and fabric, waits 250ms after typing and cancels older requests.

### Images

On upload, check type and size (JPEG, PNG or WebP, up to 10 MB), rename the file and strip its metadata. A queued job makes WebP copies at 480, 960, 1600 and 2400px wide. The `ProductImage` component writes `srcset`, `sizes`, width and height. Only the hero loads early.

## 6. Routes

| Address | Name | Notes |
| --- | --- | --- |
| `/` | home | |
| `/clothing`, `/new-arrivals` | products.index | Same page, different defaults |
| `/products/{slug}` | products.show | |
| `/collections`, `/collections/{slug}` | collections | |
| `/search` | search | JSON for suggestions |
| `/bag`, `/bag/items/{item}` | bag | GET, POST, PATCH, DELETE |
| `/wishlist`, `/wishlist/{product}` | wishlist | GET, PUT, DELETE |
| `/checkout` | checkout | GET, POST |
| `/orders/{number}/{token}` | orders.confirmation | |
| `/webhooks/payhere` | payhere.notify | POST, signature checked |
| `/account`, `/account/orders/{number}` | account | Signed in |
| `/about`, `/faq`, `/shipping-returns`, `/contact` | pages | |
| `/admin/...` | admin | overview, products, categories, collections, inventory, orders, customers, reports, settings |

## 7. Security

- Validate every write with a Form Request. Never use `$request->all()`.
- List `$fillable` on every model. `role`, `status` and all `_lkr` columns are never fillable.
- Limit rates: sign-in 5 a minute, checkout 10, contact 3, search 60.
- An admin account cannot be created from the website. Use `php artisan store:make-admin`, and require two-factor sign-in.
- Ask for the password again before exporting customers.
- Send a content security policy that allows form posts to PayHere.
- Log order numbers, never names, addresses, phone numbers or tokens.

## 8. Errors

| Problem | What the shopper sees |
| --- | --- |
| Size not chosen | "Choose a size to add this to your bag." |
| Not enough stock | "Only 2 left in size M. We've updated your bag." |
| Item sold out at checkout | The item by name, and a button to continue without it |
| Price changed | The new total, and a button to accept it |
| Payment failed | "Your payment didn't go through. Your bag is saved, so you can try again." |
| Server problem | A plain page with a link home and a reference number |

Domain errors are named exceptions such as `InsufficientStock`. One handler turns them into messages.

## 9. Testing

### What each layer covers

| Layer | Tool | Covers | Database |
| --- | --- | --- | --- |
| Unit | Pest | Value objects, calculators, status rules, signatures, shipping quotes | No |
| Feature | Pest | Actions, controllers, permissions, webhook, jobs | PostgreSQL |
| Architecture | Pest | The structure rules below | No |
| Component | Vitest | React components and hooks | No |
| Journey | Playwright | Five full paths | Seeded |

Use PostgreSQL for feature tests, because SQLite ignores row locks and has no trigram search.

**Targets:** 95% line coverage in `app/Domain`, 80% overall. Coverage finds gaps and does not prove quality, so the cases below matter more.

### Rules for unit tests

- Test behaviour, not private methods.
- One reason to fail per test, laid out as arrange, act, assert.
- Use datasets for tables of inputs.
- Freeze time with `$this->travelTo()`. Never sleep.
- Fake only what is outside the app: mail, storage, queue, payment gateway. Never mock Eloquent or `Money`.
- Build records with factories and named states: `Product::factory()->published()->soldOut()`.

### Unit cases that must exist

| Subject | Cases |
| --- | --- |
| `Money` | Adds, multiplies, compares, refuses negatives, formats 24500 as `LKR 24,500` and 0 as `LKR 0` |
| `BagCalculator` | Empty bag, one line, several lines, quantity above one, delivery added, delivery unknown |
| `OrderStatus` | Every allowed change, and every other pair refused, using a dataset of all 64 pairs |
| `ShippingQuoter` | Standard everywhere, express only in Colombo, no rate for a district |
| PayHere hash | Known value matches, two decimals, no commas |
| PayHere message | Good signature accepted; changed amount, status, order or signature refused; every status code mapped |
| `ProductFilters` | Defaults, unknown category ignored, unknown sort falls back to Featured |
| Phone number | `077 123 4567` and `+94 77 123 4567` become one format; short numbers refused |

```php
it('CHK-5 adds delivery to the bag total', function () {
    $totals = (new BagCalculator)->calculate(
        lines: [
            new BagLine(Money::lkr(24_500), quantity: 1),
            new BagLine(Money::lkr(18_900), quantity: 2),
        ],
        shipping: Money::lkr(450),
    );

    expect($totals->subtotal->rupees)->toBe(62_300)
        ->and($totals->total->rupees)->toBe(62_750);
});

it('ADM-8 allows only listed status changes', function (OrderStatus $from, OrderStatus $to) {
    $allowed = [
        'payment_pending' => ['placed', 'cancelled'],
        'placed' => ['confirmed', 'cancelled'],
        'confirmed' => ['packed', 'cancelled'],
        'packed' => ['shipped', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    expect($from->canBecome($to))->toBe(in_array($to->value, $allowed[$from->value], true));
})->with(OrderStatus::cases())->with(OrderStatus::cases());
```

### Feature cases that must exist

- **Last item.** With one left, the first order succeeds, the second is refused and stock ends at 0. Add one test with two real database connections to prove the lock works.
- **Changed price.** A total sent by the browser has no effect on the order.
- **Pressed twice.** Two checkouts with one key create one order.
- **Failure halfway.** If creating items fails, there is no order and stock is unchanged.
- **Webhook.** A good message marks the order paid. The same message again changes nothing. A bad signature returns 400 and changes nothing. A payment after cancellation is marked for review. Card fields are not saved.
- **Unpaid orders.** Cancelled at 31 minutes, untouched at 29, stock returned once.
- **Permissions.** Every admin route refuses visitors and customers. Loop over the route list so new routes are covered automatically.
- **Privacy.** A customer cannot open another customer's order. A guest cannot open an order without its token.
- **Bag merge.** Quantities add up and stop at stock.
- **Old orders.** Editing a product's name or price does not change a past order.

### Architecture tests

- `App\Domain` does not use `App\Http`, `Inertia` or `Illuminate\Http`.
- Classes in `Data` and value objects are final and readonly.
- Actions have one public method, `handle`.
- No `dd`, `dump` or `ray`, and no `env()` outside `config`.

### React tests

Find elements by role and label, as a shopper would. Test:

- `ProductCard`: quick add asks for a size, then sends the right variant.
- `SizeSelector`: sold-out sizes cannot be chosen; the error is announced.
- `BagDrawer`: opens, traps focus, closes with Escape, returns focus.
- `useProductFilters`: changes the address and keeps the other filters.
- `CheckoutForm`: shows server errors beside the right field; city follows district.
- `formatLKR`: matches the PHP format exactly.

### Journeys

1. Visitor buys with cash on delivery on a phone-sized screen.
2. Visitor starts a card payment, a signed sample message arrives, confirmation shows paid.
3. Visitor fills a bag, signs in, and the bag is kept.
4. Admin adds a product with images and stock, and it appears in the store.
5. Admin moves an order to Delivered, and the customer sees it.

Run an accessibility check with axe on every page in these journeys. Run all layers except journeys on every push, and journeys before merging.

## 10. Visual design

Open the matching picture in `design-reference/screens/` before building a screen. Match its layout, spacing and type. Working React source is in `design-reference/source/`: use it as the pattern, converted to TypeScript and Tailwind.

`Plate` in that source draws stand-in garments. Do not carry it into the store; use `ProductImage`.

### Screens

| Picture | Page | Notes |
| --- | --- | --- |
| `01-home-desktop`, `02-home-phone` | Home | Announcement bar, full-screen hero, new arrivals, category pair, story, footer |
| `03-clothing` | Clothing, New Arrivals | Filters and sort in the address, "Show more" button |
| `04-product-desktop`, `05-product-phone` | Product | Right column stays in view; fixed Add to bag on phones |
| `06-bag` | Bag drawer | Full screen on phones |
| `07-checkout` | Checkout | No main menu; summary folds to one line on phones |
| `08-admin-overview`, `09-admin-product` | Admin | Same theme, tighter spacing |

No picture yet: size guide, image zoom, sign-in, wishlist, account, collections, content pages, reports. Build them from the same parts and rules. Collections use full-width images with the name in `display-lg`; policies use an accordion in one narrow column; reports use plain charcoal charts with labelled axes.

### Colour

| Name | Use |
| --- | --- |
| `off-white` | Page background |
| `ivory` | Quiet panels, footer of the drawer, table headings |
| `beige` | Behind product photographs, one warm block a page |
| `sand` | Large shapes only, never text |
| `black` | Announcement bar, primary button, selected size, footer |
| `charcoal`, `ink-muted` | Main and secondary text |
| `on-dark`, `on-dark-muted` | Text on black, charcoal and dark photographs |
| `edge` | Input and button outlines |
| `hairline` | Lines between rows, never around an input |
| `success`, `caution`, `danger` | Status, always with a word |

### Theme names in Tailwind

`theme.css` creates the classes. Colours: `bg-ivory`, `text-ink-muted`, `border-edge`. Type: `text-title`, `text-body`, `text-ui`, with `font-serif` or `font-sans`. Spacing `s1` to `s8` is 4, 8, 12, 16, 24, 40, 64 and 120px: `p-s5`, `gap-s6`. Fixed sizes: `h-control`, `h-control-sm`, `h-header`, `w-drawer`, `max-w-container`. Breakpoints: `md` from 701px, `lg` from 1081px. The default Tailwind colours are switched off on purpose.

### Type and shape

- Libre Caslon Display for page, collection and product names. Never below 24px.
- Hanken Grotesk for everything else. Prices and table figures use tabular numbers.
- `text-caps` with `uppercase` for navigation, product labels and hero links only. Buttons use sentence case.
- On phones, `campaign` is 36px, `display-lg` 40px and `title` 32px.
- Square corners everywhere. Only colour swatches and the bag count are round.
- One shadow, `shadow-lift`, for things that float. Never on cards.
- Grid: four columns from 1081px, three from 701px, two below.

### Motion

Hover 240ms, image fade 500ms, bag drawer 420ms, page change 300ms. Use CSS and Inertia's view transitions. With Reduce Motion on, change at once.

### Accessibility

- Every control is at least 44px tall, apart from the small colour dots on cards.
- Focus is a 2px outline with a 2px gap.
- Quick add is always visible on touch screens, because they have no hover.
- Bag changes, result counts and errors are announced.
- One `h1` a page, and a "Skip to content" link first.

### Words

"Bag", never "cart". "Colour", never "color", in text people read. Plain sentences about cloth, cut and fit. No emoji and no exclamation marks.

## 11. Performance and search engines

- Main image within 2.5 seconds on a mid-range phone over 4G.
- Storefront pages send full HTML from the server.
- No storefront page runs more than 15 database queries. Test it.
- Cache categories, settings and collections, and clear them when an admin saves.
- Each page has its own title and description. Product pages carry Product structured data with price in LKR and stock.
- Provide a sitemap, and one official address for filtered lists.

## 12. Build phases

Finish a phase, with its tests passing, before the next.

| Phase | Build | Requirements | Finished when |
| --- | --- | --- | --- |
| 0. Foundation | Starter kit, PostgreSQL, theme, fonts, layouts, base components, all check commands, CI, architecture tests | NAV-1, 2, 4, 5 | Every command in `CLAUDE.md` passes and the empty store has its header and footer |
| 1. Core rules | `Money`, `BagCalculator`, `OrderStatus`, `ShippingQuoter`, `ProductFilters`, phone number, PayHere hash | None on screen | Every unit case in section 9 passes |
| 2. Catalogue data | Tables, models, factories, seeders, image job | ADM-2, 3, 4 | Seeding gives 24 products spread over all six categories, some sold out |
| 3. Admin products | Admin sign-in, products, categories, collections, stock, settings | ADM-1 to 6, 11, NAV-6 | Journey 4 passes |
| 4. Storefront | Home, Clothing, product, search, quick view, collections | HOME, CAT, PDP, PAGE-2, 3, UX | Matches pictures 01 to 05. Add to bag and wishlist buttons are drawn here and connected in phase 5 |
| 5. Bag and wishlist | Guest and signed-in bag, merge, drawer, toast, wishlist | BAG, NAV-3, PAGE-5 | Journey 3 passes |
| 6. Checkout | Checkout, cash on delivery, PayHere, webhook, unpaid orders, emails | CHK | Journeys 1 and 2 pass, and a PayHere sandbox payment works on staging |
| 7. Orders and reports | Admin orders, customers, reports, My Account | ADM-7 to 10, PAGE-6 | Journey 5 passes |
| 8. Content and launch | About, Contact, FAQ, policies, speed, accessibility, security review | PAGE-1, 4, 7, 8, section 6 | Every "Done when" test passes and no placeholder remains |
