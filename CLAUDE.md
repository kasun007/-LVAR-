# Project instructions

A premium clothing store for Sri Lanka, with an admin area. Laravel 13, Inertia 3, React 19, TypeScript, Tailwind CSS 4, PostgreSQL.

## Read first

1. `docs/REQUIREMENTS.md`: what to build. Every requirement has an ID and a "Done when" test.
2. `docs/DESIGN.md`: architecture, patterns, database, tests, visual rules and build phases.
3. `design-reference/screens/`: how it must look. Open the matching picture before building a screen.

If the two documents disagree, REQUIREMENTS decides what and DESIGN decides how. If something is missing from both, ask. Do not invent it.

## How to work

- Build one phase from DESIGN section 12 at a time. Stop at the end of a phase, report which requirement IDs are done, and wait.
- Write the test with the code. For anything in `app/Domain`, write the test first.
- Put the requirement ID in the test name: `it('BAG-3 updates the total when quantity changes')`.
- Never weaken, skip or delete a test to make it pass. If a test looks wrong, say so.
- Keep commits small, one behaviour each.

## Rules that must not be broken

- Money is a whole number of rupees in the `Money` value object. Never a float.
- The server calculates every price and total. Never accept one from the browser.
- An order becomes paid only after a verified server message from the payment gateway. Never from the return page.
- Stock changes only inside a database transaction with the rows locked.
- Controllers hold no business rules. They validate, call one Action and return a response.
- Order status changes only through `TransitionOrder`.
- Every admin route has the `admin` middleware and a policy check.
- Secrets live in `.env`. Never commit them, log them or send them to the browser.
- Use only the colours, type and spacing in `design-reference/theme.css`. No hex values in components.

## Checks before a task is done

```bash
php artisan test          # backend tests
npm run test              # React tests
vendor/bin/phpstan        # static analysis, level 8
vendor/bin/pint --test    # PHP style
npm run types             # TypeScript, strict
npm run lint
npm run build
```

All must pass. If a script does not exist yet, add it in Phase 0.
