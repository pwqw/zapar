---
description: The scaffolding half of layer 0 - Docker environment, Make targets, the five guards, worktrees and the CI and release contract of the stack.
---

# 00 — Scaffolding

- **Layer:** `base/zapar` — commit 0 of 18 over `upstream/master`.
- **Depends on:** `upstream/master`.
- **Precedes:** the whole stack; the first product layer is `feat/acl` (layer 1).
- **Status:** delivered.

Layer 0 is a **snapshot**, not a runnable base. Five seams land later: `withMiddleware()` (layer 3,
`feat/anonymous-sessions`), the `LicenseServiceInterface` binding (layer 5, `feat/forced-plus`),
`koel_readable_text_color()` (layer 11, `feat/branding`), `seo_title()`/`seo_head()` (layer 16,
`feat/share-metadata`). The fifth is frontend-only: `Auth.vue` imports `LoginMethods.vue`, the
`login-form.footer` host created in `feat/login-cover` (layer 17), and the PHP oracle does not resolve
Vue imports, so only the tip builds. The platform half is [`01 — Platform`](01-platform.md).

## What it does

Layer 0 (`base/zapar`) sets up the dev environment and the fork's operating contract: Docker image,
entrypoint, MariaDB compose, Makefile, five guards, worktree helper, workflows and tag validator. It is
not a module: there is no `app/Features/Scaffolding/`.

## How it works

### Environment

| Piece | What it brings |
|---|---|
| `Dockerfile` | `php:8.4-fpm` with `pdo_sqlite`, `pdo_mysql`, `pdo_pgsql`, `gd`, `zip`, `imagick`, `intl`, `xsl`, `exif`, `pcntl`, `bcmath`, Composer, Node 22, `pnpm@10`, `concurrently` and `ffmpeg`; 50M uploads and `max_execution_time` of 3600. |
| `docker-entrypoint.sh` | Installs `vendor` and `node_modules` when missing, writes `.env` from `.env.example`, runs `koel:init` once, clears caches in local/development and starts `artisan serve` with both watch builds. |
| `docker-compose.yml` | MariaDB 11.8.9 with a healthcheck, the `koel-mariadb-data` volume and the `koel` network. |

### First run

`make setup` builds everything and seeds the database, then `make dev` serves on
`http://localhost:8000` with MariaDB, PHP 8.4 and the asset watch. Nothing needs PHP or Node on the
host; `make logs` and `make shell` cover the container.

### Day to day

The container watch recompiles `.vue` and `.ts` changes; there is no separate Vite. `make hot-rm`
returns the app to the `public/build` manifest.

### Reviewing a layer

Read a layer by its own delta, `git diff <anchor>~1..<anchor>`, never `merge-base`: `main` sits at the
tip, so an anchor's merge base is the anchor itself. For layer 0:

```bash
git diff base/zapar~1..base/zapar
```

Anchors stay local: `origin` gets `main` and the release tags, nothing else.

### Worktrees

One branch, one worktree. `main` lives in the main checkout; every other branch lives under
`<dirname(main checkout)>/worktrees/`, resolved by name, never by path. `scripts/worktree.sh` is the
only entry point:

| Command | What it does |
|---|---|
| `list [--json]` | Lists each worktree with branch, path, HEAD and state. |
| `path <branch>` | Prints the worktree path of that branch. |
| `ensure <branch>` | Creates the worktree of an existing branch; never creates branches. |
| `remove <branch> [--force]` | Removes the worktree that owns the branch. |
| `env [branch\|dir]` / `env --all` | Normalizes `.env` for development (MariaDB + `APP_KEY`). |
| `normalize_env <dir>` | Normalizes the `.env` of a directory; this is what `make env` uses. |
| `doctor [--json]` | Audits duplicates, dirty trees and a leftover rebase/merge; fails on a hard problem. |

`scripts/integration.sh` stays, but its `integration/dev` branch is retired. The operating manual
lives in `AGENTS.md` and `.opencode/`.

### Make targets

| Target | What it does |
|---|---|
| `make help` | Lists the targets from the `##` comments. |
| `make setup` | `build` + `install-deps` + `data`. |
| `make build` | Builds the `koel/web` image. |
| `make env` | Normalizes `.env` for development: MariaDB, `APP_KEY` and a `koel_<slug>` database. |
| `make db` | Starts MariaDB and creates this worktree's database. |
| `make db:shell` | Opens a MariaDB session on the worktree's database. |
| `make db:legacy` | Imports a v9.2 dump into `koel_legacy`; drops the existing database. |
| `make db:parity` | Runs the read-only parity checks against `koel_legacy`. |
| `make db:reset` | Deletes the MariaDB volume; destructive for every local database. |
| `make db:logs` | Follows the MariaDB container logs. |
| `make dev` / `make up` | Runs `koel-web-dev` on port 8000, code mounted, named volumes. |
| `make install-deps` | Installs Composer and Node into the volumes; retries without a frozen lockfile when it is stale. |
| `make migrate` | `artisan migrate --force --no-interaction` in a one-off container. |
| `make data` | Recreates the database, seeds (demo when `dev:setup` exists) and imports the search index. |
| `make test` | `test-front`, then `test-backend`. |
| `make test-front` | `pnpm run test` in the container. |
| `make test-backend` | `php artisan test --compact` with SQLite in memory. |
| `make test-guards` | `node --test scripts/guards/*.test.mjs scripts/ci/*.test.mjs` in a container. |
| `make logs` / `make shell` | Follows the logs or opens an interactive shell. |
| `make stop` / `make down` / `make clean` | Stops containers; `clean` also removes the image and the storage volume, never the MariaDB one. |
| `make hot-rm` | Deletes `public/hot` to serve the `public/build` manifest. |

### Guards

| Guard | What it protects |
|---|---|
| `feature-purity-guard.mjs` | Measures `feat/NN-*` branches against `merge-base main`. The stack no longer uses that model: with the `~1` metric, 10 of the 18 anchors touch central files. |
| `routes-baseline-guard.mjs` | The fork's route surface (`routes/api.base.php` plus each `app/Features/*/routes/*.php`). A missing route fails unless `JUSTIFIED_ROUTE_REMOVAL=1`. |
| `endpoints-contract.mjs` | Every frontend call resolves to a backend route, and every endpoint declared in a `guard/endpoints.json` exists. |
| `migration-risk-guard.mjs` | Flags `dropColumn`, `Schema::rename`, `renameColumn`, `->change` and dropped tables in the `up()` of new migrations; `down()` is ignored. |
| `agentic-docs-guard.mjs` | Validates skill and agent frontmatter, `opencode.json` and the `docs/zapar/` references in `AGENTS.md`. |

Process variables:

| Variable | What it is for | Default |
|---|---|---|
| `JUSTIFIED_ROUTE_REMOVAL` | `1` lets baseline routes be missing. | empty |
| `GUARD_MIGRATION_BASE` | Ref the migrations are compared against. | `origin/main_v8`, falling back to `main_v8`, `origin/main`, `main` |
| `GUARD_MIGRATION_ACK` | `1` accepts destructive operations in `up()`. | empty |

`pnpm run guard:all` runs the five guards in order; `pnpm run guard:purity` audits purity alone.

### CI and release

`main` triggers no workflow. The layer touches 12 workflow files; the directory holds 13, `release.yml`
untouched. Nine fired on `integration/dev` — `pipeline`, `regression-guardrails`,
`lint-backend`, `lint-frontend`, `unit-frontend`, the three `test-backend-*`,
`test-proxy-auth-e2e` — and their triggers are gone. Tests and lint run on `pull_request` and
`workflow_dispatch`, `pipeline.yml` keeps `workflow_dispatch` alone, `regression-guardrails.yml` keeps
`workflow_dispatch` and `workflow_call`.

The tag is the only automatic gate:

```text
annotated tag zapar_vX.X.X
  > validation: pattern, .version, annotated object, -Y order
  > guards + backend SQLite/PostgreSQL/MariaDB + frontend + lint + build
  > composer install > zapar:upgrade-data --preflight > zapar:backup-database
  > migrate > zapar:upgrade-data --profile=production
  > mkdir -p storage/app/public/images > storage:link --relative (only if public/storage is missing)
  > public/storage/images preflight > config:clear
  > zapar:upgrade-legacy-artwork (only when pending) > caches > zapar:smoke-test
```

`deploy-tag.yml` fires on `zapar_v*`, requires a new tag reachable from `main` that was never moved or
deleted, and calls `deploy-ssh.yml` with the exact SHA; that one also takes a `workflow_dispatch` by SHA
and runs the on-host preflight, backup, migrations, bridge, legacy-artwork copy, caches and smoke test
with the application's own configuration. `build.yml`, tests and lint are `workflow_call`; `release.yml`
packages upstream assets for `v*`, outside the Zapar release.
The tag matches `.version`, today `v10.0.0`; a fix is the next `-Y`; a published tag never moves.

## Tests

| Suite | Files | Cases |
|---|---|---|
| Guards | `scripts/guards/*.test.mjs` | 67 |
| Release and CI | `scripts/ci/release-tag.test.mjs`, `scripts/ci/workflows.test.mjs` | 25 |
| Database guard | `tests/Unit/Support/TestDatabaseGuardTest.php` | 2 |

`make test-guards` runs the first two rows in a container, `make test` the full suite.
`TestDatabaseGuard` rejects anything but in-memory SQLite or the matrix's `mysql-ci`/`pgsql-ci`.

## Known limits

- **Layer 0 does not run alone.** The five seams return in layers 3, 5, 11, 16 and 17.
- **Nine workflows pointed at `integration/dev`.** The stack has no such branch.
- **The purity guard measures branches, not layers.** With `~1`, 10 of the 18 anchors touch central
  files.
- **No automatic rollback.** Restore the dump from `storage/app/backups/` or deploy an earlier tag's SHA.
- **The backup is a host command.** `php artisan zapar:backup-database` dumps with the configured driver
  and checks the exit code, `gzip -t`, size and `CREATE TABLE`; the deploy aborts on a failed dump.
- **`.dockerignore` does not exclude `media/`.** `COPY . .` inflates the image with a large media
  folder.
- **`node_modules` and `.pnpm-store` are shared volumes.** Rerun `make install-deps` after changing
  `package.json`; the fallback may modify `pnpm-lock.yaml`.
- **`make data` recreates the local database and `make migrate` migrates it.** Neither touches a real
  database.
- **Production environment rules are repository settings.** The workflow cannot prove only `zapar_v*`
  tags deploy.
