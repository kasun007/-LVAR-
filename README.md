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
make fix        # apply PHP and frontend formatting
```

CI (`.github/workflows/ci.yml`) runs the same checks on every push.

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
