---
description: How to run the Zapar gates - make test, composer cs/lint/analyze, vp check, the five Node guards, local SQLite and the MariaDB rehearsal.
---

# Testing and gates

Gates run on the stack's tree, not a feature branch. Local work uses in-memory SQLite; only the tag
workflow runs automatically. `main` and the anchors trigger nothing.

## The gates

| Gate | Command | What it covers |
|---|---|---|
| PHP format | `composer cs` | `mago format --check` |
| PHP lint | `composer lint` | `mago lint` |
| Static analysis | `composer analyze` | `phpstan analyse --memory-limit 1G --configuration phpstan.neon.dist` |
| Backend tests | `composer test` | `php artisan test --parallel` |
| Frontend format + lint | `pnpm run check` | `vp check resources/assets` |
| Frontend types | `pnpm run typecheck` | `vue-tsc --noEmit -p resources/assets/tsconfig.typecheck.json` |
| Frontend tests | `pnpm test` | `vp test` |
| Build | `pnpm run build` | `vp build && pnpm run build:sw` |
| Guard tests | `pnpm run test:guards` | `node --test scripts/guards/*.test.mjs scripts/ci/*.test.mjs` |
| The five guards | `pnpm run guard:all` | routes + migrations + endpoints + purity + agentic docs |
| Everything in Docker | `make test` | `test-front` then `test-backend` |
| Guards in Docker | `make test-guards` | The `test:guards` suite against this worktree |

`make test-front` runs `pnpm run test` in the container; `make test-backend` runs
`php artisan test --compact` with `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`. `make test`
chains both. The Docker targets need `docker run`; when the socket proxy blocks it, the human runs
them on the host or in CI.

```text
FAST  |  composer cs          mago format --check
      |  composer lint        mago lint
      |  composer analyze     phpstan
      |  pnpm run check       vp check resources/assets
      |  pnpm run typecheck   vue-tsc --noEmit
      v
      |  composer test        php artisan test --parallel
      |  pnpm test            vp test
      |  pnpm run test:guards node --test scripts/...
      |  pnpm run guard:all   the five guards
      v
SLOW  |  pnpm run build       vp build && pnpm run build:sw
      |  make test            test-front, then test-backend
```

One test:

```bash
php artisan test --compact tests/Feature/MySongs/ListMySongsTest.php
php artisan test --compact --filter=testName
```

## Backend

`composer test` runs `php artisan test --parallel`. Paratest repeats an environment failure across
hundreds of identical tests: when that crowd appears, check the environment.

**`TestDatabaseGuard` refuses any database that is not disposable.** `Tests\Support\TestDatabaseGuard`
accepts only `sqlite` with `:memory:` and the `mysql-ci` and `pgsql-ci` connections the matrix
workflows export. Development and production connections (`mysql`, `mariadb`, `pgsql`, `sqlsrv`) and
file-backed SQLite are refused always; no variable re-enables them. A persistent database in `.env`
stops the suite before it writes.

To force the local environment:

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --compact
```

`phpunit.xml.dist` already sets `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`, and raises
`memory_limit` to 1024M.

## Frontend

```bash
pnpm install --frozen-lockfile
pnpm run check
pnpm run typecheck
pnpm test
pnpm run build
```

`typecheck` misses a missing `.vue`: `resources/assets/js/types.d.ts` declares `module '*.vue'`, so
every SFC import resolves even when the file does not exist. Only `pnpm run build` catches it.

## The five guards

| Guard | Command | What it proves | Limit |
|---|---|---|---|
| Routes | `node scripts/guards/routes-baseline-guard.mjs` | Every route in `scripts/guards/baselines/fork-routes.json` still exists; new ones are reported. It reads `routes/api.base.php` and each `app/Features/*/routes/*.php`. | Compares names, not handlers or middleware. `--write` rewrites the baseline; `JUSTIFIED_ROUTE_REMOVAL=1` accepts a deliberate removal. |
| Endpoints | `node scripts/guards/endpoints-contract.mjs` | Every `http.get/post/put/patch/delete('…')` in `resources/assets/js/{stores,features}` has a backend route, and every declared critical endpoint exists. | Dynamic paths (`${…}`) are skipped. |
| Migrations | `node scripts/guards/migration-risk-guard.mjs` | No `dropColumn`, `renameColumn`, `change`, `Schema::rename` or `drop` without an explanation in a new `up()`. | Reads `database/migrations/` **and** `app/Features/*/database/migrations/`. Exceptions live in `scripts/guards/baselines/acknowledged-risky-migrations.json`. The base is chosen by `GUARD_MIGRATION_BASE` (default: `origin/main_v8`, `main_v8`, `origin/main`, `main`). |
| Purity | `node scripts/guards/feature-purity-guard.mjs` | The numbered v2-generation branches still in `refs/heads` (except the `01a`–`01e` capability branches) touch no central file and carry no merge, measured from their merge-base. | Does not audit the stack's anchors. Accepts `--base <ref>`, `--warn` and `--json`. |
| Agent docs | `node scripts/guards/agentic-docs-guard.mjs` | Skills, agents and commands have valid frontmatter, `opencode.json` parses, and every `docs/zapar/` path referenced from `AGENTS.md` exists. | Does not review prose. |

`pnpm run guard:all` runs the five. `pnpm run test:guards` runs the scripts' own tests, including
`scripts/ci/release-tag.test.mjs` and `scripts/ci/workflows.test.mjs`; they use temporary
repositories and workflows and never touch the anchors.

A module has any layer's gates: its backend and frontend tests, `composer cs`, `composer lint`,
`composer analyze`, `pnpm run check`, `pnpm run guard:all` and `pnpm run test:guards`, plus the page
with the declared delta. No merge-base purity gate replaces that list.

## Reviewing a layer

A layer's purity is not measured with `merge-base`. Its delta is the diff against the layer below:

```bash
git diff feat/streaming~1..feat/streaming
```

With `main` at the tip, an anchor's merge-base is the anchor itself, so the diff comes out empty. `~1`
points at the previous layer; for `base/zapar` it is `upstream/master`.

By that metric, 10 of the 18 product layers touch central files: `acl`, `consent`,
`anonymous-sessions`, `google-sso`, `forced-plus`, `verified-publishing`, `branding`, `streaming`,
`share-metadata` and `google-mobile-sso`. That is the stack working as designed: review requires the **declared delta**, the
layer page listing the centrals it touches and why.

After rebuilding a layer, check twice:

```bash
git log --oneline --first-parent upstream/master..main   # still 19
git diff <old-main> <new-main>                           # only the intended change
```

## CI and deploy

The only automatic trigger is a `zapar_v*` tag. `.github/workflows/deploy-tag.yml` validates the tag,
runs the guards, the backend matrix (SQLite, PostgreSQL and MariaDB), frontend tests, backend lint and
static analysis, frontend lint and the build, then calls `deploy-ssh.yml` with the tag's SHA. An
invalid tag runs nothing and touches no server.

Push and pull-request workflows remain in `.github/workflows/`: `pipeline.yml` runs the full suite on
every push to `main`, and the `pull_request` workflows run on pull requests. The anchors run no CI.

The matrix's `mysql-ci` and `pgsql-ci` connections exist only in those workflows, pointing at the
disposable services they provision: `TestDatabaseGuard` accepts them, and they are useless locally.

## Local SQLite and the MariaDB rehearsal

SQLite `:memory:` is the local mode and the default of `make test-backend` and `composer test`; the
guard above refuses anything else, and `.env` pointing at MariaDB stops the suite.

The v9.2 bridge rehearsal has a disposable MariaDB (`koel-mariadb`, `mariadb:11.8.9`):

- `make db` starts the container on the `koel` network and creates `koel_<slug>`.
- `make env` points `.env` at MariaDB (`DB_CONNECTION=mysql`, `DB_HOST=mariadb`) and generates
  `APP_KEY`.
- `make db:legacy LEGACY_DUMP=…` recreates `koel_legacy` and imports the v9.2 dump, which is not
  committed.
- `make db:parity` runs the eight read-only checks against `koel_legacy`.
- `make db:reset` deletes the MariaDB volume; `make stop` and `make clean` preserve it.

Run the rehearsal against the real dump, with the dev container on the `koel` network:

```bash
make db
make db:legacy LEGACY_DUMP=$HOME/zapar-dumps/db-zapar-v9.2.sql
docker exec -e DB_CONNECTION=mysql -e DB_HOST=mariadb -e DB_DATABASE=koel_legacy \
  -e DB_USERNAME=root -e DB_PASSWORD=root koel-web-dev \
  php artisan zapar:upgrade-data --from=9.2 --dry-run --profile=rehearsal --report=storage/app/zapar-dry.json
make db:parity
```

Drop `--dry-run` for the real run. The dry run writes its report without changing the database;
`--profile=rehearsal` requires exact equality with the inspected dump, while `--profile=production` (the
default) validates structural invariants and tolerates count drift. The real run reports `status=pass` and
`rolled_back=false`; a second run reports `already_applied` and changes no count; `db:parity` is `ok` on
all eight rows.

`docker exec` works by container name and is limited to the environment's allowlist (`koel-*`
included). The agent never runs `make dev`, `make test`, `make migrate`, `make data` or `docker run`;
the human does, and the agent checks with `docker logs`.

## The golden rule

**A fix goes to the layer that owns the behavior.** Modules go to their layer, capabilities to the
layer that introduced them, shared seams to `base/zapar`. A layer touching a central file is
legitimate when its page declares it. Nothing is patched outside its owning layer; nothing deploys
without a validated tag.
