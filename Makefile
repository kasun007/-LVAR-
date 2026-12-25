# Every command runs inside Docker. Run `make help` for the list.

export UID := $(shell id -u)
export GID := $(shell id -g)

DC   := docker compose
EXEC := $(DC) exec app
RUN  := $(DC) run --rm --no-deps app

.DEFAULT_GOAL := help

.PHONY: help
help: ## List the commands
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[1m%-14s\033[0m %s\n", $$1, $$2}'

# ---------------------------------------------------------------- lifecycle

.PHONY: setup
setup: ## First run: build, install, migrate and seed
	@test -f .env || cp .env.example .env
	$(DC) build
	$(DC) up -d db
	$(RUN) composer install
	$(RUN) npm ci
	$(RUN) php artisan key:generate --ansi
	$(RUN) php artisan storage:link --ansi
	$(DC) up -d
	$(EXEC) php artisan migrate --seed --ansi

.PHONY: up
up: ## Start every service
	$(DC) up -d

.PHONY: down
down: ## Stop every service
	$(DC) down

.PHONY: shell
shell: ## Open a shell in the app container
	$(EXEC) bash

.PHONY: logs
logs: ## Follow the logs
	$(DC) logs -f

.PHONY: fresh
fresh: ## Rebuild the database from scratch and seed it
	$(EXEC) rm -rf storage/app/public/products storage/app/public/collections
	$(EXEC) php artisan migrate:fresh --seed --ansi

# ---------------------------------------------------------------- checks (CLAUDE.md)

.PHONY: test
test: ## Backend tests (Pest)
	$(EXEC) php artisan test

.PHONY: test-unit
test-unit: ## Backend unit and architecture tests only
	$(EXEC) php artisan test --testsuite=Unit,Architecture

.PHONY: coverage
coverage: ## Backend tests with coverage targets from DESIGN section 9
	$(EXEC) php artisan test --coverage --min=80

.PHONY: routes
routes: ## Regenerate the typed route helpers (Wayfinder)
	$(EXEC) php artisan wayfinder:generate --with-form

.PHONY: test-js
test-js: routes ## React tests (Vitest)
	$(EXEC) npm run test

.PHONY: stan
stan: ## Static analysis, Larastan level 8
	$(EXEC) vendor/bin/phpstan analyse --memory-limit=1G

.PHONY: pint
pint: ## PHP style check
	$(EXEC) vendor/bin/pint --test

.PHONY: types
types: routes ## TypeScript, strict
	$(EXEC) npm run types

.PHONY: lint
lint: ## Lint the frontend
	$(EXEC) npm run lint

.PHONY: build
build: ## Production asset build
	$(EXEC) npm run build

.PHONY: journeys
journeys: ## Browser journeys with accessibility checks (reseeds the database)
	$(MAKE) fresh
	$(EXEC) bash -c 'until [ "$$(php artisan tinker --execute="echo DB::table(\"jobs\")->count();")" = "0" ]; do sleep 1; done'
	docker run --rm --network host -v "$(CURDIR):/app" -w /app/tests/Browser \
		-e PAYHERE_MERCHANT_SECRET="$$(grep ^PAYHERE_MERCHANT_SECRET= .env | cut -d= -f2-)" \
		mcr.microsoft.com/playwright:v1.66.1-noble \
		bash -c 'npm install --silent --no-audit --no-fund && npx playwright test'

.PHONY: check
check: test test-js stan pint types lint build ## Every check in CLAUDE.md

.PHONY: fix
fix: ## Apply PHP and frontend formatting
	$(EXEC) vendor/bin/pint
	$(EXEC) npm run format
