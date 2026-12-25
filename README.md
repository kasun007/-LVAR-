# Luxury Fashion

A premium clothing store for Sri Lanka, with an admin area.
Laravel 13, Inertia 3, React 19, TypeScript, Tailwind CSS 4 and PostgreSQL, run in Docker.

- What to build: [`docs/REQUIREMENTS.md`](docs/REQUIREMENTS.md)
- How to build it: [`docs/DESIGN.md`](docs/DESIGN.md)
- How it must look: [`design-reference/screens/`](design-reference/screens)
- Rules for working on it: [`CLAUDE.md`](CLAUDE.md)

## Run it

You need Docker (Docker Desktop, OrbStack or Colima) and `make`. Nothing else is installed on your machine.

```bash
make setup     # first time: build images, install, migrate, seed
make up        # start
make down      # stop
make help      # every command
```

| Service                 | Address                                           |
| ----------------------- | ------------------------------------------------- |
| Store                   | <http://localhost:8000>                           |
| Vite (hot reload)       | <http://localhost:5173>                           |
| Mailpit (outgoing mail) | <http://localhost:8025>                           |
| PostgreSQL              | `localhost:5432`, user `store`, password `secret` |

Ports can be changed in `.env` (`APP_PORT`, `VITE_PORT`, `DB_FORWARD_PORT`, `MAILPIT_PORT`).

### Containers

| Service     | Image                                 | Role                                                                 |
| ----------- | ------------------------------------- | -------------------------------------------------------------------- |
| `app`       | `docker/php/Dockerfile`, target `dev` | PHP-FPM 8.5 with Node 24, Composer and PCOV                          |
| `web`       | nginx                                 | Serves `public/` and passes PHP to `app`                             |
| `vite`      | same as `app`                         | `npm run dev`                                                        |
| `queue`     | same as `app`                         | `php artisan queue:work`                                             |
| `scheduler` | same as `app`                         | `php artisan schedule:work`                                          |
| `db`        | postgres 18                           | Main database and a separate `testing` database, both with `pg_trgm` |
| `mailpit`   | mailpit                               | Catches every email sent locally                                     |

The `prod` target in the same Dockerfile builds a slim image with compiled assets and no dev tools.

## Data

`make fresh` rebuilds the database and seeds it:

- **Everywhere:** Sri Lanka's 25 districts with their main towns, and delivery rates (standard LKR 450 everywhere, express LKR 950 in Colombo only).
- **Outside production only:** 24 demonstration products over six categories, three of them sold out, three collections with header images, and seven sample customers (`customer@example.com` and `customer.a@example.com` to `customer.f@example.com`, password `password`). The seeder refuses to run in production.

Sample photographs are free [Unsplash](https://unsplash.com/license) images in `database/seeders/photos/`, credited in `CREDITS.md` there. The seeder cuts each to the 3:4 product shape with a close crop for the detail view, and sends it through the real image pipeline. Stock photography has no back views, so the back view (PDP-1) arrives with the client's own photographs, which must replace these before launch. Tests use flat colour blocks instead, for speed.

Product photographs are checked (JPEG, PNG or WebP, up to 10 MB), turned the right way up, stripped of metadata and saved under a random name. The `queue` service then makes WebP copies at 480, 960, 1600 and 2400px wide.

## Try it

After `make setup` (or `make fresh`), open <http://localhost:8000>.

| Who      | Sign in                                                 | Password   |
| -------- | ------------------------------------------------------- | ---------- |
| Customer | `customer@example.com`                                  | `password` |
| Admin    | `admin@example.com`, then <http://localhost:8000/admin> | `password` |

The admin area needs two-factor sign-in. Locally, `.env` can set `STORE_ADMIN_TWO_FACTOR=false` to skip it; never in production. Create real admins with `php artisan store:make-admin you@example.com`.

Emails, such as order confirmations, appear in Mailpit at <http://localhost:8025>.

To try a card payment, set sandbox `PAYHERE_MERCHANT_ID` and `PAYHERE_MERCHANT_SECRET` in `.env`. PayHere cannot reach `localhost`, so use a tunnel for its notifications; the journeys use a signed sample message instead.

## What it does

- **Storefront:** home with a campaign image, Clothing and New Arrivals with filters and sort in the address, product pages with zoom and a size guide, live search, quick view, collections, wishlist.
- **Bag and checkout:** a bag kept for 60 days for guests and merged on sign-in, single-page checkout with all 25 districts, standard and express delivery, cash on delivery or card through PayHere's hosted page, confirmation page and email.
- **Accounts:** profile and order history; customers see only their own orders.
- **Admin:** overview, products with images and stock by colour and size, categories, collections, inventory, orders with status changes, customers, sales reports, messages and settings.
- **Content:** About, FAQ, Shipping and Returns, and a contact form.

## Checks

Every check from `CLAUDE.md` runs inside the container:

```bash
make check      # all of the below
make test       # Pest: unit, architecture and feature tests (PostgreSQL)
make test-js    # Vitest and React Testing Library
make stan       # Larastan, level 8
make pint       # PHP style
make types      # TypeScript, strict
make lint       # oxlint
make build      # production assets
make coverage   # Pest with coverage, at least 80% overall
make journeys   # the five browser journeys with axe checks (reseeds the database)
make fix        # apply PHP and frontend formatting
```

CI (`.github/workflows/ci.yml`) runs the same checks on every push. Journeys run with `make journeys` before merging, as DESIGN section 9 asks.

## Layout

```text
app/Domain/        business rules, no HTTP (Money, BagCalculator, OrderStatus…)
app/Http/          controllers, form requests, resources, middleware
resources/js/      pages, layouts, components, hooks
tests/Unit/        rules without the framework or a database
tests/Architecture structure rules from DESIGN section 9
tests/Feature/     HTTP, actions and permissions against PostgreSQL
docker/            images and service config
```
