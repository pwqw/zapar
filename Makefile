.PHONY: help setup build up down dev env db db\:shell db\:legacy db\:parity db\:reset db\:logs install-deps test-front test-backend test stop clean logs shell hot-rm migrate data test-guards

# Variables
IMAGE_NAME := koel/web
CONTAINER_NAME_DEV := koel-web-dev
CONTAINER_NAME_TEST := koel-web-test
# Named volumes persist across `docker run --rm` and are shared by dev, test and shell,
# so dependencies only need to be installed once.
VOL_VENDOR := koel-web_vendor
VOL_NODE_MODULES := koel-web_node_modules
VOL_PNPM_STORE := koel-web_pnpm_store
# Per-worktree storage volume: keeps the TNT search index, cache and logs stable
# across `make dev` restarts and shared between the dev server and `make data`.
WORKTREE_SLUG := $(notdir $(CURDIR))
VOL_STORAGE := koel-web_storage-$(WORKTREE_SLUG)
CONTAINER_NAME_DATA := koel-web-data-$(WORKTREE_SLUG)
# Passed to the entrypoint; 0 reuses the persisted dependency volumes on start.
INSTALL_COMPOSER_DEPS ?= 1
INSTALL_NODE_DEPS ?= 1

COMPOSE := docker compose
DB_SERVICE := mariadb
DB_CONTAINER := koel-mariadb
DB_SLUG := $(subst -,_,$(WORKTREE_SLUG))
DB_NAME := koel_$(DB_SLUG)
LEGACY_DB_NAME := koel_legacy
LEGACY_DUMP ?=

# One-off container bound to the calling worktree. Works without `make dev`.
# The `koel` network is created by `make db`; create it here for targets that do
# not depend on `db` (for example `test-guards`).
RUN_IN_WORKTREE = (docker rm -f $(CONTAINER_NAME_DATA) 2>/dev/null || true); \
	docker network inspect koel >/dev/null 2>&1 || docker network create koel >/dev/null; \
	docker run --rm --name $(CONTAINER_NAME_DATA) --entrypoint sh \
	--network koel \
	-v $(CURDIR):/var/www/html \
	-v $(VOL_VENDOR):/var/www/html/vendor \
	-v $(VOL_STORAGE):/var/www/html/storage \
	$(IMAGE_NAME)

help: ## Show available targets
	@echo "Available targets:"
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-15s\033[0m %s\n", $$1, $$2}'
	@grep -E '^db\\:[a-z]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = "## "}; {name = $$1; sub(/:[^:]*$$/, "", name); gsub(/\\:/, ":", name); printf "\033[36m%-15s\033[0m %s\n", name, $$2}'

build: ## Build the Docker image
	docker build -t $(IMAGE_NAME) .

setup: ## First run in a worktree: build the image, install dependencies and seed the database
	@$(MAKE) --no-print-directory build
	@$(MAKE) --no-print-directory install-deps
	@$(MAKE) --no-print-directory data

up: dev ## Alias for `make dev`

down: stop ## Alias for `make stop`

env: ## Normalize .env for local dev (MariaDB + APP_KEY). Idempotent.
	@bash scripts/worktree.sh normalize_env $(CURDIR)

db: ## Start MariaDB and create this worktree's database
	@$(COMPOSE) up -d --wait
	@$(COMPOSE) exec -T $(DB_SERVICE) mariadb -uroot -proot -e "CREATE DATABASE IF NOT EXISTS \`$(DB_NAME)\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
	@echo "Database $(DB_NAME) ready: mariadb:3306 from containers, 127.0.0.1:3306 from the host."

db\:shell: ## Open a MariaDB session on this worktree's database
	$(COMPOSE) exec $(DB_SERVICE) mariadb -uroot -proot $(DB_NAME)

db\:legacy: ## Import the v9.2 dump into koel_legacy (drops the existing database)
	@test -n "$(LEGACY_DUMP)" || { echo "LEGACY_DUMP is not set. Point it at a local copy of the v9.2 dump (never commit it), e.g. make db:legacy LEGACY_DUMP=$$HOME/zapar-dumps/db-zapar-v9.2.sql" >&2; exit 1; }
	@test -f "$(LEGACY_DUMP)" || { echo "Missing dump: $(LEGACY_DUMP)" >&2; exit 1; }
	@$(COMPOSE) exec -T $(DB_SERVICE) mariadb -uroot -proot -e "DROP DATABASE IF EXISTS \`$(LEGACY_DB_NAME)\`; CREATE DATABASE \`$(LEGACY_DB_NAME)\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
	docker exec -i $(DB_CONTAINER) mariadb -uroot -proot --default-character-set=utf8mb4 $(LEGACY_DB_NAME) < "$(LEGACY_DUMP)"
	@echo "Imported $(LEGACY_DUMP) into $(LEGACY_DB_NAME)."

db\:parity: ## Run the read-only parity checks against koel_legacy
	docker exec -i $(DB_CONTAINER) mariadb -uroot -proot --table --default-character-set=utf8mb4 $(LEGACY_DB_NAME) < scripts/zapar/legacy-parity.sql

db\:reset: ## Delete the MariaDB volume (destructive: all local databases are lost)
	$(COMPOSE) down -v

db\:logs: ## Follow the MariaDB container logs
	$(COMPOSE) logs -f mariadb

dev: env db ## Run Laravel + `vp build --watch` in Docker (production-like, no HMR). http://localhost:8000
	@test -f .env || { echo "Missing .env. Run: make env" >&2; exit 1; }
	@docker stop $(CONTAINER_NAME_DEV) 2>/dev/null || true
	docker run --rm \
		--name $(CONTAINER_NAME_DEV) \
		--network koel \
		-p 8000:8000 \
		-e INSTALL_COMPOSER_DEPS=$(INSTALL_COMPOSER_DEPS) \
		-e INSTALL_NODE_DEPS=$(INSTALL_NODE_DEPS) \
		-v $(CURDIR):/var/www/html \
		-v $(VOL_VENDOR):/var/www/html/vendor \
		-v $(VOL_NODE_MODULES):/var/www/html/node_modules \
		-v $(VOL_PNPM_STORE):/var/www/html/.pnpm-store \
		-v $(VOL_STORAGE):/var/www/html/storage \
		$(IMAGE_NAME)

install-deps: ## Install vendor + node_modules into the Docker volumes (requires network)
	docker run --rm \
		-v $(CURDIR):/var/www/html \
		-v $(VOL_VENDOR):/var/www/html/vendor \
		-v $(VOL_NODE_MODULES):/var/www/html/node_modules \
		-v $(VOL_PNPM_STORE):/var/www/html/.pnpm-store \
		--entrypoint sh \
		$(IMAGE_NAME) \
		-c 'set -e; cd /var/www/html && composer install --no-interaction --prefer-dist && \
			if ! pnpm install --frozen-lockfile; then \
				echo "pnpm-lock.yaml is out of date with package.json; regenerating it" >&2; \
				pnpm install --no-frozen-lockfile; \
			fi'

# Tests: `--entrypoint sh` bypasses docker-entrypoint.sh, which always starts the server.
# The same volumes as `dev` are mounted, so already-installed dependencies work offline.
test-front: ## Front-end tests only (pnpm run test)
	docker run --rm --name $(CONTAINER_NAME_TEST) --entrypoint sh \
		-v $(CURDIR):/var/www/html \
		-v $(VOL_NODE_MODULES):/var/www/html/node_modules \
		-v $(VOL_PNPM_STORE):/var/www/html/.pnpm-store \
		$(IMAGE_NAME) -c 'set -e; cd /var/www/html; pnpm run test'

test-backend: ## Back-end tests only (php artisan test --compact)
	docker run --rm --name $(CONTAINER_NAME_TEST) --entrypoint sh \
		-e DB_CONNECTION=sqlite \
		-e DB_DATABASE=:memory: \
		-v $(CURDIR):/var/www/html \
		-v $(VOL_VENDOR):/var/www/html/vendor \
		$(IMAGE_NAME) -c 'set -e; cd /var/www/html && php artisan test --compact'

test: ## Front-end + back-end tests (runs test-front and test-backend)
	@echo "==> Running front-end tests..."
	@$(MAKE) --no-print-directory test-front
	@echo "==> Running back-end tests..."
	@$(MAKE) --no-print-directory test-backend

stop: ## Stop and remove the containers
	@docker stop $(CONTAINER_NAME_DEV) $(CONTAINER_NAME_TEST) 2>/dev/null || true
	@docker rm $(CONTAINER_NAME_DEV) $(CONTAINER_NAME_TEST) 2>/dev/null || true
	@$(COMPOSE) stop 2>/dev/null || true

clean: ## Remove the containers, the image and this worktree's storage volume
	@docker stop $(CONTAINER_NAME_DEV) $(CONTAINER_NAME_TEST) 2>/dev/null || true
	@docker rm $(CONTAINER_NAME_DEV) $(CONTAINER_NAME_TEST) 2>/dev/null || true
	@docker rmi $(IMAGE_NAME) 2>/dev/null || true
	@docker volume rm $(VOL_STORAGE) 2>/dev/null || true

logs: ## Follow the dev container logs
	docker logs -f $(CONTAINER_NAME_DEV)

hot-rm: ## Remove public/hot so assets are served from the public/build manifest
	@rm -f public/hot && echo "Removed public/hot."

migrate: env db ## Run migrations in the current worktree (one-off container)
	@$(RUN_IN_WORKTREE) -c 'set -e; cd /var/www/html; php artisan migrate --force --no-interaction'

data: env db ## Recreate the database and seed it (admin always, demo data when the seeders module is present), then import the search index. Works without `make dev`.
	@$(RUN_IN_WORKTREE) -c 'set -e; cd /var/www/html; \
		test -f vendor/autoload.php || { echo "Missing vendor. Run: make install-deps" >&2; exit 1; }; \
		mkdir -p storage/app/public/images; \
		if php artisan list --raw | grep -q "^dev:setup "; then \
			php artisan dev:setup --force; \
		else \
			php artisan migrate:fresh --force --no-interaction; \
			php artisan koel:init --no-assets --no-interaction --no-scheduler; \
		fi; \
		php artisan koel:search:import; \
		chown -R www-data:www-data storage'

test-guards: ## Run the guard and CI-script test suites in a container bound to this worktree (works without `make dev`)
	@$(RUN_IN_WORKTREE) -c 'set -e; cd /var/www/html; node --test scripts/guards/*.test.mjs scripts/ci/*.test.mjs'

shell: ## Open an interactive shell in the container
	docker run -it --rm \
		-v $(CURDIR):/var/www/html \
		-v $(VOL_VENDOR):/var/www/html/vendor \
		-v $(VOL_NODE_MODULES):/var/www/html/node_modules \
		-v $(VOL_PNPM_STORE):/var/www/html/.pnpm-store \
		--entrypoint /bin/bash \
		$(IMAGE_NAME)