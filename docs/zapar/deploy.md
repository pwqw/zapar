---
description: How production deploys work on Hostinger - only a validated zapar_vX.X.X tag deploys, pinned by SHA, with mandatory backup, migrations, the data bridge, caches and a smoke test.
---

# Deploy on Hostinger

A validated release tag is the only deploy trigger, pinned by SHA and preceded by the full suite. `main` runs
the full suite on every push and never deploys: it is a linear stack of 18 layers. `deploy-tag.yml` validates
the tag, runs the suite and builds the assets; `deploy-ssh.yml` is the documented escape hatch.

## Deploy contract

| Item | Value |
|---|---|
| Workflow | `.github/workflows/deploy-tag.yml` → `build.yml` → `deploy-ssh.yml` |
| Server PHP | 8.4 (`/opt/alt/php84`) |
| Backup | Mandatory `DB_BACKUP_COMMAND`, checked and restorable |
| Data bridge | `php artisan zapar:upgrade-data --from=9.2` after `migrate --force` |

## CI

`validate` in `deploy-tag.yml` guards every other job, so an invalid tag never reaches the suite:

| Stage | Workflow | What it runs |
|---|---|---|
| Guards | `regression-guardrails.yml` | Guard unit tests, routes baseline, feature purity, migration risk, endpoint contract, agentic docs |
| Backend | `test-backend-sqlite.yml`, `test-backend-pgsql.yml`, `test-backend-mariadb.yml` | The suite on the three engines |
| Frontend | `unit-frontend.yml` | `vp test` |
| Lint | `lint-backend.yml`, `lint-frontend.yml` | `mago format --check`, `mago lint`, `phpstan`; `vp check` |
| Build | `build.yml` | `public/build` from the tagged commit, uploaded as `public-build` |
| Deploy | `deploy-ssh.yml` | Backup, migrate, bridge, caches, smoke test |

Nine workflows used to trigger on `integration/dev`, now retired: test and lint run on `pull_request` and
`workflow_dispatch`, `pipeline.yml` runs the full suite on every push to `main` (and on manual dispatch), and
`regression-guardrails.yml` runs through `pipeline.yml`, `deploy-tag.yml` or a manual dispatch. No workflow
names the branch.

## Tag rules

| Rule | Detail |
|---|---|
| Format | `zapar_vX.X.X` or `zapar_vX.X.X-Y` |
| `X.X.X` | Must equal `.version` without the leading `v` |
| `Y` | Integer ≥ 1, the next value after the existing subversions; it requires the base tag to exist |
| Origin | The tagged commit must be an ancestor of `origin/main` |
| Type | The tag must be annotated |
| New tag | Only a new tag push deploys; moving or deleting a published tag never deploys |
| Immutability | A published tag never moves; a fix is a new tag (`-Y`) |
| Old scheme | `zapar-vN-YYYY-MM-DD` and `zapar_v9.2` do not match and never deploy |

`scripts/ci/release-tag.mjs` holds the rule and `scripts/ci/release-tag.test.mjs` covers it; the `Validate
release tag` job runs it before any test, build or server access.

## What the deploy does

`deploy-ssh.yml` is called with `sha: ${{ github.sha }}` inside `environment: production` and a
`deploy-production` concurrency group, so one deploy runs at a time.

```text
tag zapar_vX.X.X pushed
   |
   v
validate: pattern, .version, annotated object, ancestor, -Y order
   |  ABORT: invalid tag
   v
guards + backend x3 + frontend + lint, on the tagged SHA
   |  ABORT: any red job
   v
build.yml -> public-build artifact
   |  ABORT: artifact head SHA != target
   v
DB_BACKUP_COMMAND -> verified dump          <- mandatory
   |  ABORT: unset, non-zero, no restore proof
   v
migrate --force -> zapar:upgrade-data --from=9.2
   |  ABORT: Pending, failed or empty report
   v
config:cache, route:cache, view:cache, queue:restart
   |
   v
smoke test: HEALTHCHECK_URL returns success
```

1. Resolves the target SHA and the `public-build` run; the artifact's head SHA must equal the target.
2. Aborts before touching the host if `DB_BACKUP_COMMAND` or `HEALTHCHECK_URL` is missing.
3. Downloads the `public-build` artifact and prepares the SSH key.
4. In `REPO_PATH`, fetches `origin/main` and tags, checks the SHA is an ancestor of `origin/main`, then
   `git reset --hard` and `git clean -fd` to that exact commit.
5. Copies the assets with `rsync -avz public/build/ $REPO_PATH/public/build/`.
6. Runs the mandatory database backup; the workflow fails if the command is unset or exits non-zero.
7. Runs the § Manual flow commands in that order under Hostinger's PHP 8.4
   (`/opt/alt/php84/usr/bin/php` and `.../composer`); `migrate:status` fails on a `Pending` migration, and the
   bridge on a non-zero exit or an empty report.
8. Smoke test: `HEALTHCHECK_URL` returns success. The release checklist also covers admin and v9.2
   manager/artist login, a listener, an SSO account, playback, public share and radio.

The workflow **aborts** on a bad validation or suite job, a missing or failed backup, a failed
`migrate:status`/`migrate --pretend`, pending migrations, an empty bridge report, or a failed smoke test.

### Backup contract

```text
+----------------------------------------------------------------------+
| THE BACKUP IS MANDATORY AND SELF-VERIFYING                           |
| DB_BACKUP_COMMAND dumps, checksums and proves a restore; the deploy  |
| aborts when it is unset or exits non-zero.                           |
+----------------------------------------------------------------------+
```

It runs before `migrate` and must restore into a scratch database (or an equivalent verified restore);
verification lives inside the command, rehearsed in OBS-09, so the workflow adds no second secret. Keep the
backup path in the command or the server's standard location; the deploy log records its output.

## Manual flow

`deploy-ssh.yml` stays available through `workflow_dispatch` for an operator rollback or a recovery. Neither
`main` nor a branch is a trigger: both inputs are explicit.

- `sha`: the full 40-character commit to deploy, verified as an ancestor of `origin/main` before the reset.
- `build_run_id`: the run that produced `public-build` (a standalone `Build` run or a previous `Deploy Tag`
  run); mandatory for `workflow_dispatch`, and without it there are no assets.

Use the same commands in the same order, pinning the SHA:

```bash
cd "$REPO_PATH"
SHA=<commit to deploy>
git fetch origin main --tags
git merge-base --is-ancestor "$SHA" origin/main
git reset --hard "$SHA"
git clean -fd
# mandatory verified backup
"$DB_BACKUP_COMMAND"
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate:status
php artisan migrate --force --pretend
php artisan migrate --force
php artisan zapar:upgrade-data --from=9.2 --report=storage/app/zapar-upgrade.json
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Assets (`public/build`) are built in CI and copied with `rsync`; building them on the server needs Node and
`pnpm install --frozen-lockfile && pnpm run build`, and is slower and more fragile.

**The reset wipes the server.** It deletes local changes and the unversioned files in `REPO_PATH`, so confirm
nothing useful lives there before the first deploy. `.env` survives, because `git clean -fd` without `-x`
respects ignored files. The SHA pin means a later reset to another commit does not silently revert changes.

## Secrets and environment

| Secret / variable | Purpose | Required |
|---|---|---|
| `SSH_DEPLOY_KEY` | SSH key used to reach the server | Yes |
| `SSH_HOST` | Server host | Yes |
| `SSH_PORT` | SSH port | Yes |
| `SSH_USER` | SSH user | Yes |
| `REPO_PATH` | Checkout path on the server | Yes |
| `DB_BACKUP_COMMAND` | Verified, restorable backup; runs before `migrate` | Yes |
| `HEALTHCHECK_URL` | Smoke-test URL | Yes |
| `GITHUB_TOKEN` | Downloads the `public-build` artifact | Automatic |

Configure the GitHub `production` environment to allow only tags matching `zapar_v*`.

## Environment variables

Fifteen variables are the fork's own and three are upstream's, used by the SSO and radio layers.
`.env.example` and `docs/environment-variables.md` are the canonical inventory, updated with every change.

| Variable | Read in | Purpose | Default | Origin |
|---|---|---|---|---|
| `FORCE_PLUS_LICENSE` | `config/koel.php:202` | Resolve every license check as Plus without a license | `false` | fork |
| `KOEL_ALLOW_ANONYMOUS` | `config/koel.php:276` | Let visitors listen to public content without an account | `false` | fork |
| `KOEL_ANONYMOUS_SESSION_LIFETIME` | `config/koel.php:277` | Hours of inactivity before an anonymous session expires | `48` | fork |
| `LEGAL_TERMS_URL` | `config/koel.php:265` | Terms fallback when Settings → Legal is empty | empty | fork |
| `LEGAL_PRIVACY_URL` | `config/koel.php:266` | Privacy-policy fallback | empty | fork |
| `LEGAL_VERSION` | `config/koel.php:267` | Legal version label fallback | empty | fork |
| `SSO_GOOGLE_ENABLED` | `config/services.php:48` | Hide the Google button and disable the Google routes | `true` | fork |
| `SSO_GOOGLE_REDIRECT_URI` | `config/services.php:51` | Public Google callback; defaults to `<APP_URL>/auth/google/callback` | empty | fork |
| `RADIO_METADATA_TIMEOUT` | `config/koel.php:218` | Seconds spent reading a station's current-track metadata (min. 1) | `5` | fork |
| `RADIO_METADATA_CACHE_TTL` | `config/koel.php:219` | Seconds a metadata result is cached (min. 1) | `15` | fork |
| `CSP_ENABLED` | `config/csp.php:9` | Send a Content-Security-Policy header | `false` | fork |
| `CSP_REPORT_ONLY` | `config/csp.php:10` | Send the policy as report-only | `true` | fork |
| `CSP_FRAME_ANCESTORS` | `config/csp.php:11` | Origins allowed to frame Koel | `'self'` | fork |
| `CSP_EMBED_FRAME_ANCESTORS` | `config/csp.php:20` | Origins allowed to frame the embed player | `*` | fork |
| `CSP_MEDIA_SRC_MAX_ORIGINS` | `config/csp.php:26` | Cap on radio origins in `media-src`; never below 8 | `30` | fork |
| `SSO_DEFAULT_ROLE` | `config/koel.php:257` | Role for a first SSO login: `user` or `guest` | `user` | upstream v10 |
| `SSO_GOOGLE_HOSTED_DOMAIN` | `config/services.php:52` | Restrict Google sign-in to a Workspace domain | empty | upstream v10 |
| `RADIO_ENABLED` | `config/koel.php:217` | Enable radio in the API and the interface | `true` | upstream v10 |

`SSO_GOOGLE_CLIENT_ID` and `SSO_GOOGLE_CLIENT_SECRET` are upstream; the fork adds the switch and redirect.

### Settings that are not environment variables

| Setting | Content |
|---|---|
| `branding` | `name`, `description`, `logo`, `cover`, `favicon`, `share_image`, `accent_color` |
| `embedded_pages` | `pages` (title, slug, embed URL, back URL); the v9.2 `google_doc_pages` key is mapped here |
| `legal_terms_url` / `legal_privacy_url` | legal links; the v9.2 `terms_url` / `privacy_url` keys are mapped here |
| `welcome_message` | `body`, `variables`; the v9.2 string and `welcome_message_variables` are merged here |
| `media_path` | local media root |
| `opengraph` | v9.2 key; its description is merged into the branding and the original key is preserved |

A radio's `stream_host` is a v9.2 column, not a setting: the bridge merges it into `stream_origins`.

## Migrations

The stack's migrations run over the v9.2 schema before the bridge and are additive: `promote_public_ids` and
`scope_settings_to_organizations` either already ran on v9.2 or copy the settings instead of dropping them. The
gate is `migrate --pretend` on the restored backup, then `migrate --force` with no `Pending` left.

`2026_11_30_120000_add_verified_to_users_table` guards v9.2 compatibility: the column already exists there, so
the migration skips it and the bridge copies the values 1:1.

## Upgrading the v9.2 production data

The production database started on `zapar_v9.2` (`.version` v9.1.1) and must reach the current schema without
losing a row. Migrations alone cannot: roles changed, consent moved to `consent_acceptances`, SSO passwords are
empty strings, settings were org-scoped and several zapar-only columns have no native destination. The bridge
runs **after** `migrate --force`:

```bash
php artisan zapar:upgrade-data --from=9.2 --report=storage/app/zapar-upgrade.json
php artisan zapar:upgrade-data --from=9.2 --dry-run --report=storage/app/zapar-upgrade-dry-run.json
```

What it does:

| Domain | Rule |
|---|---|
| Roles | `ADMIN`→`ADMIN`; `MANAGER`→`MANAGER`; `MODERATOR`→`MANAGER`; `ARTIST`→`MANAGER`; `USER`→`USER` with the four management abilities. 29 managers in total. |
| Verified | Copies `users.verified` 1:1; the admin stays unverified. The bridge never recomputes it. |
| Users | `invited_by_id = NULL`, `invitation_accepted_at = created_at`, no soft-deleted users; empty SSO passwords become `NULL`. With no inviter, scoped management shows existing accounts only to Admin. |
| Content | Never rewrites `is_public`; 243 public / 9 private songs, 3 public radios and 3 public podcasts stay as they are. |
| Consent | 408 `user_consent_logs` become `consent_acceptances` with the current legal fingerprint. |
| Settings | The eight keys map to the current registry; unknown keys are copied to `legacy.*`; no setting is deleted. |
| Media | Paths are preserved. Missing local files are counted in the report, never moved. |

Safety rules:

- **Fail-closed.** It aborts without writing when an applied migration is unknown, when the schema is not
  fully migrated, when the source does not match the rehearsed v9.2 profile (counts, roles, verified,
  visibility), when a role has no destination, or when consent logs exist without legal settings.
- **Idempotent.** A marker in `settings` (`zapar_upgrade_data`) makes a second run a no-op; a lock
  (`zapar_upgrade_data_lock`, stale after one hour) prevents two deploys from running it at once.
- **Transactional.** Every write happens in one transaction; a failure rolls everything back and exits
  non-zero, and the report records `rolled_back: true`.
- **Non-destructive.** It never deletes rows, re-privatizes content, clears settings or drops the legacy
  tables/columns; `model_has_roles` rows are remapped, so their count stays the same.
- **No PII in the report.** Counts, role names, setting keys and migration names only.
- **Portable.** The bridge uses the query builder; the only raw SQL is `SET column = other_column`, which
  behaves the same on MySQL, SQLite and PostgreSQL.

`--dry-run` validates the source and prints the planned role, visibility, consent and password counts without
writing. `--report` writes the full before/after parity table.

Feature layers add their migrations under `app/Features/<Module>/database/migrations/`; review the
`migrate --pretend` output in the run log.

## Checklist

### Before

1. **Back up the database** and verify the restore; the deploy enforces `DB_BACKUP_COMMAND`, and the release
   owner repeats the restore in the rehearsal.
2. Snapshot `REPO_PATH` (`tar`, or at least `.env` and `storage/`).
3. Restore the backup into staging and rehearse `php artisan migrate --pretend` plus
   `php artisan zapar:upgrade-data --from=9.2 --dry-run --report=...`; read the report.
4. Review § Environment variables in the server's `.env`.
5. PHP: CI runs 8.3, the server 8.4 (`/opt/alt/php84`); deploy uses that binary or newer.
6. **v9.2 profile**: 144 users (1 admin, 3 managers, 1 moderator, 25 artists, 114 users), 12 verified, 243/9
   songs, 3 radios and 3 podcasts; the bridge fails closed on a mismatch.
7. Media path and a green `--dry-run` report from OBS-09.
8. `.version` matches the tag (`git show <tag>:.version`), the tag is annotated, on `main`, and pushed by the
   release owner.

### After

1. `GET /` returns 200 with fresh assets, not cached.
2. Login works for an `ADMIN`, a v9.2 manager, a v9.2 artist (now a manager), a listener and an SSO account.
3. Song playback, public share metadata and radio playback work.
4. An unverified `USER` sees the publish button disabled and stays out of public listings; a verified manager
   can publish.
5. `php artisan migrate:status` reports no `Pending`.
6. The upgrade report says `status: pass` and its counts match the source.
7. Settings show the legacy branding, legal, embedded pages and welcome message, with no setting deleted.
8. Radios keep their stream origins and keep playing.
9. `storage/logs/laravel.log` has no errors from the first requests.
10. The release notes record the SHA, tag, backup path and report path.

### Rollback

- **Code:** deploy the previous tag's SHA through `deploy-ssh.yml` (`workflow_dispatch` with that SHA and the
  `build_run_id` that built it), or cut a new tag (`zapar_vX.X.X-1`); never move or delete a published tag.
  Never `git reset --hard` back as a rollback strategy: history is lost and the next deploy pushes the change
  again.
- **Database:** **never** run `php artisan migrate:rollback` in production. The migrations are not symmetric
  and one `down()` is intentionally a no-op (the age-consent removal), leaving a schema no version of the code
  expects. Restore the verified backup instead.
- **Bridge:** a failure before commit rolls the transaction back, so restore the backup only if the command
  reported success and a later step failed. The marker is in `settings` (`zapar_upgrade_data`); do not delete
  it to guess a second run.

### Rehearsal

Before the first data-migrating release, OBS-09 runs the same order against a copy of production: backup,
restore test, `migrate`, `zapar:upgrade-data --dry-run`, parity report and login. The release does not ship
until it is green; a deploy that fails after the backup leaves the server stopped with instructions to
restore it, never to attempt a partial rollback.

Locally the same order runs on MariaDB, the production engine: `make db` starts the database container,
`make db:legacy` imports the v9.2 dump into `koel_legacy`, and `make db:parity` checks the read-only parity
assertions, with the exact commands in `docs/zapar/testing.md`.
