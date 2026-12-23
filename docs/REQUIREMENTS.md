# Requirements

What the store must do. `DESIGN.md` says how to build it. Refer to requirements by ID in tests and commits.

Items marked **Proposed** are not in the client's brief. Build them unless told otherwise.

## 1. Purpose

Build a premium clothing store for customers in Sri Lanka, with an admin area to run it. It should feel like an international fashion label and never like a store template.

The brief names COS, Zara, Massimo Dutti, Aje and Reformation as references for tone and quality. Their layouts, photography and marks are not to be copied.

## 2. Who uses it

| User | What they need |
| --- | --- |
| Visitor | Browse, search, filter, preview, keep a bag and a wishlist |
| Customer | Everything a visitor can do, plus a profile, saved wishlist and order history |
| Store admin | Manage products, stock, prices, orders and customers, and read sales reports |

## 3. Scope

**In scope:** storefront, checkout, customer accounts, content pages, admin dashboard, database and image handling.

**Not in the brief, so out of scope unless added:** native apps, other currencies, other languages, discount codes, gift cards, product reviews, loyalty points and physical-store stock.

## 4. Storefront requirements

### Navigation and homepage

| ID | Requirement | Done when |
| --- | --- | --- |
| NAV-1 | Logo in the centre. New Arrivals, Clothing, Dresses and Tops on the left; Collections and About Us on the right | All six links work on every storefront page |
| NAV-2 | Search, account and shopping bag icons | Each opens its panel or page and has a spoken label |
| NAV-3 | Live item count on the bag | The count changes when an item is added, without a page reload |
| NAV-4 | Sticky navigation | The bar stays visible while scrolling |
| NAV-5 | Mobile menu | All links, account and wishlist are reachable on a phone |
| NAV-6 | Announcement bar above the header. **Added after the brief** | An admin can change its text and link, or hide it |
| HOME-1 | Full-screen campaign image showing a model in the clothing | The image fills the first screen on desktop and phones and stays sharp |
| HOME-2 | Headline "THE ART OF EVERYDAY ELEGANCE" with the subtitle from the brief | Text is real text and readable over the image |
| HOME-3 | Links "Explore collection" and "Shop new arrivals", underlined over the image | They open Collections and New Arrivals |
| HOME-4 | Editorial homepage below the hero | It shows new products, category features and a brand story |

### Catalogue

| ID | Requirement | Done when |
| --- | --- | --- |
| CAT-1 | Product cards with image, name, LKR price, available colours | Every published product shows all four |
| CAT-2 | New arrival and Bestseller labels | The label set in admin appears on the card |
| CAT-3 | Alternative image on hover | The back view fades in; touch screens show it in the product gallery |
| CAT-4 | Quick add to bag | A shopper picks a size on the card and the item goes in the bag |
| CAT-5 | Wishlist icon | One press saves the product, a second removes it |
| CAT-6 | Filters: All products, Dresses, Tops, Shirts, Trousers, Skirts, Accessories | The grid and count update, and the filter is in the page address |
| CAT-7 | Sort: Featured, Newest, Price low to high, Price high to low, Bestselling | Order is correct with any filter |
| CAT-8 | Quick product preview | Colour, size and Add to bag work without leaving the page |
| CAT-9 | Search with product suggestions | Matching products appear while typing |

### Product details

| ID | Requirement | Done when |
| --- | --- | --- |
| PDP-1 | Large gallery with front, back and detail views | All three show for every product |
| PDP-2 | Image zoom | Works with a mouse, touch and keyboard |
| PDP-3 | Name, price, description, colour, size (XS to XL), quantity | Changing colour changes the images and available sizes |
| PDP-4 | Size guide | Opens over the page and keeps the shopper's choices |
| PDP-5 | Add to bag and Add to wishlist | Adding without a size shows a clear message |
| PDP-6 | Estimated delivery information | Shown beside Add to bag |
| PDP-7 | Product information, fabric and material, care, shipping and returns | All four sections are present |
| PDP-8 | You may also like | Shows other products that are in stock |

### Shopping bag

| ID | Requirement | Done when |
| --- | --- | --- |
| BAG-1 | Drawer that slides in from the right | Opens after adding from the product page and from the bag icon |
| BAG-2 | Thumbnail, name, colour, size, unit price, quantity, remove | Each line shows all of them |
| BAG-3 | Subtotal, delivery charge, total | Figures update at once when a line changes |
| BAG-4 | Continue shopping and Proceed to checkout | Both work from the drawer |
| BAG-5 | The bag is kept between visits | Closing and reopening the browser keeps the items |
| BAG-6 | Toast when a product is added | Names the product, colour and size |
| BAG-7 | Illustrated empty bag and empty wishlist | Each offers a way back to products |

### Checkout

| ID | Requirement | Done when |
| --- | --- | --- |
| CHK-1 | Customer information, email, phone | Mistakes are explained beside the field |
| CHK-2 | Delivery address with district and city | All 25 districts are listed and the city list follows the district |
| CHK-3 | Shipping method | The price of each method shows and the total updates |
| CHK-4 | Payment method | A method can be chosen and the order completes or fails with a clear message |
| CHK-5 | Order summary in LKR | Matches the bag exactly |
| CHK-6 | Secure and mobile friendly | Card numbers never touch the store's servers; checkout can be completed on a 360px-wide phone |
| CHK-7 | **Proposed:** guest checkout | An order can be placed without an account |
| CHK-8 | **Proposed:** order confirmation page and email | Both show the order number, items, total and address |

### Other pages

| ID | Page | Must contain |
| --- | --- | --- |
| PAGE-1 | About Us | Brand story and design philosophy |
| PAGE-2 | Collections | Curated collections, each with its own page |
| PAGE-3 | New Arrivals | Latest products first |
| PAGE-4 | Contact Us | Contact form and business information |
| PAGE-5 | Wishlist | Saved products, with a way to add them to the bag |
| PAGE-6 | My Account | Profile and order history |
| PAGE-7 | FAQ | Common questions, grouped by topic |
| PAGE-8 | Shipping & Returns | Store policies |

### Finish

| ID | Requirement | Done when |
| --- | --- | --- |
| UX-1 | Smooth page transitions, hover effects and image fades | They match the timings in DESIGN section 10 |
| UX-2 | Skeleton loading states | Product grids and product pages show them while loading |

## 5. Admin requirements

| ID | Requirement | Done when |
| --- | --- | --- |
| ADM-1 | Add, edit and delete products | A change appears on the store without a new release; delete asks first |
| ADM-2 | Upload several images per product | Images can be ordered and marked front, back or detail |
| ADM-3 | Manage categories | Categories can be added, renamed, ordered and hidden |
| ADM-4 | Manage sizes and colours | Each colour and size pair is its own stock item |
| ADM-5 | Update prices | Past orders keep the price that was paid |
| ADM-6 | Track inventory | Stock falls when an order is placed; low and sold-out items are listed |
| ADM-7 | View orders | Orders can be searched and filtered by status and date |
| ADM-8 | Update order status | The customer sees the new status in My Account |
| ADM-9 | Sales reports | Sales by day, product and category for a chosen period |
| ADM-10 | Manage customers | An admin can see contact details and past orders |
| ADM-11 | Admin only | A signed-in customer cannot open or call any admin function |

## 6. Quality requirements

The brief asks for the outcomes. The measures below are **Proposed**.

| Area | Measure |
| --- | --- |
| Devices | Works on desktop, laptop, tablet and phone, from 360px to 1920px wide |
| Speed | Main image appears within 2.5 seconds on a mid-range phone over 4G |
| Stability | Images reserve their space, so nothing jumps while loading |
| Accessibility | Meets WCAG 2.2 AA; every task can be done with a keyboard |
| Security | Secure sign-in, access rules checked on every request, prices and totals calculated on the server |
| Privacy | Collects only what an order needs, with a privacy notice reviewed against Sri Lankan data protection law |
| Browsers | Current and previous versions of Chrome, Safari, Edge, Firefox and Samsung Internet |

## 7. Fixed technology

Laravel, Inertia, React, TypeScript, Tailwind CSS and PostgreSQL. The bag, filters, search, wishlist, checkout and admin must really work and cannot be static demonstrations.

Business rules must be covered by unit tests. See DESIGN section 9.

## 8. Changes from the original brief

| Brief | Now |
| --- | --- |
| Next.js and Supabase | Laravel, Inertia and React with PostgreSQL |
| Logo on the left | Logo in the centre, links on both sides |
| Large headline with two buttons | Smaller centred headline with two underlined links |
| No announcement bar | One line above the header, edited in admin |

## 9. Gaps in the brief

- **Wishlist has no place in the navigation.** The brief lists search, account and bag icons only. This design puts Wishlist in the account menu, the mobile menu and the footer.
- **Accessories do not come in XS to XL.** They use "One size" unless the client says otherwise.
- **Clothing, Dresses and Tops overlap.** Clothing shows every garment. Dresses and Tops open the same page with a filter applied.
- **Shirts, Trousers and Skirts are filters but not navigation links.** They are reached through Clothing.

## 10. Open decisions and what to assume

Build with these assumptions and keep each one easy to change. None of them should be written into more than one place.

| Question | Assume until told | Where it lives |
| --- | --- | --- |
| Brand name | "Luxury Fashion", set in type with no logo | `config/store.php` |
| Payment methods | Card through PayHere, and cash on delivery | `config/payments.php` |
| Delivery charges | Standard LKR 450, express LKR 950 in Colombo district only | `shipping_rates` table |
| Delivery times | Standard 2 to 4 working days, express next working day | `shipping_rates` table |
| Guest checkout | Allowed | `config/store.php` |
| Delivery area | Sri Lanka only | `districts` table |
| Return policy | Placeholder text, clearly marked | `pages` table |
| Admin roles | One role with full access | `users.role` |
| Languages | English only | |
| Photography | Neutral placeholder blocks, never published | Seeders |

**Ask before launch:** brand name, return policy, delivery charges, PayHere merchant account, business contact details and real photographs.
