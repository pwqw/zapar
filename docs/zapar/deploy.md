---
description: How production deploys work on Hostinger - only a validated zapar_vX.X.X tag deploys, pinned by SHA, with an on-host backup, migrations, the data bridge, a non-destructive legacy-artwork copy, caches and a smoke test.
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
| Backup | `php artisan zapar:backup-database` on the host, before `migrate` |
| Data bridge | `php artisan zapar:upgrade-data --from=9.2` after `migrate --force` |
| Legacy artwork | `php artisan zapar:upgrade-legacy-artwork`: copies `public/img/storage/` onto the `images` disk after a `.tgz` backup (only when files are pending), keeping the originals |
| Smoke test | `php artisan zapar:smoke-test` on the host |

## CI

`validate` in `deploy-tag.yml` guards every other job, so an invalid tag never reaches the suite:

| Stage | Workflow | What it runs |
|---|---|---|
| Guards | `regression-guardrails.yml` | Guard unit tests, routes baseline, feature purity, migration risk, endpoint contract, agentic docs |
| Backend | `test-backend-sqlite.yml`, `test-backend-pgsql.yml`, `test-backend-mariadb.yml` | The suite on the three engines |
| Frontend | `unit-frontend.yml` | `vp test` |
| Lint | `lint-backend.yml`, `lint-frontend.yml` | `mago format --check`, `mago lint`, `phpstan`; `vp check` |
| Build | `build.yml` | `public/build` from the tagged commit, uploaded as `public-build` |
| Deploy | `deploy-ssh.yml` | Backup, migrate, bridge, conditional `storage:link`, `config:clear`, legacy-artwork copy, caches, smoke test |

Nine workflows used to trigger on `integration/dev`, now retired: test and lint run on `pull_request` and
`workflow_dispatch`, `pipeline.yml` is dispatch-only, and `regression-guardrails.yml` runs through
`deploy-tag.yml` or a manual dispatch. No workflow names the branch.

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
`deploy-production` concurrency group, so one deploy runs at a time. Every server-side step runs on the
host with Hostinger's PHP 8.4 (`/opt/alt/php84/usr/bin/php` and `.../composer`). The workflow needs no
backup or health-check secret: `zapar:backup-database` and `zapar:smoke-test` read the application's own
configuration.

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
git reset --hard <sha>; rsync public/build
   |
   v
composer install
   |
   v
zapar:backup-database -> storage/app/backups/zapar-<timestamp>.sql.gz
   |  ABORT: dump, gzip, size or CREATE TABLE check fails
   v
migrate:status / migrate --pretend / migrate --force / re-check
   |  ABORT: Pending, failed or unsafe migration
   v
zapar:upgrade-data --from=9.2 --report=...
   |  ABORT: bridge fails or leaves an empty report
   v
mkdir -p storage/app/public/images, storage:link --relative only when public/storage is missing, then config:clear
   |
   v
zapar:upgrade-legacy-artwork (skipped when nothing is pending)
   |  ABORT: non-local driver with pending artwork, collision, or a failed backup/copy
   v
config:cache, route:cache, view:cache, queue:restart
   |
   v
zapar:smoke-test -> HTTP 200 + database + cache
   |  ABORT: smoke test fails
```

1. Resolves the target SHA and the `public-build` run; the artifact's head SHA must equal the target.
2. Downloads the `public-build` artifact and prepares the SSH key.
3. In `REPO_PATH`, fetches `origin/main` and tags, checks the SHA is an ancestor of `origin/main`, then
   `git reset --hard` and `git clean -fd` to that exact commit.
4. Copies the assets with `rsync -avz public/build/ $REPO_PATH/public/build/`.
5. Runs `composer install --no-dev --optimize-autoloader --no-interaction`.
6. Runs `zapar:backup-database`; the deploy aborts before migrating if the backup fails.
7. Runs `migrate:status`, `migrate --force --pretend`, `migrate --force`, then checks `migrate:status`
   again for `Pending`.
8. Runs the bridge and writes `storage/app/zapar-upgrade.json`; the deploy aborts on a non-zero exit or an
   empty report.
9. Creates `storage/app/public/images`, then the `public/storage` link with `storage:link --relative` only
   when it is missing, and aborts if `public/storage/images` is still unreachable. Clears the previous
   deploy's cached config with `config:clear`, then runs `zapar:upgrade-legacy-artwork`. The
   command takes a compressed backup under `storage/app/backups/` only when files are pending, copies the
   v9.2 artwork from `public/img/storage/` onto the `images` disk, and never removes the originals; clean
   them up by hand after verifying the deploy. With a non-local `images` driver and pending artwork the
   deploy aborts, and the media has to be moved to the bucket manually.
10. Rebuilds the caches and restarts the queue.
11. Runs `zapar:smoke-test`: it requests `APP_URL` (falling back to `127.0.0.1` with a `Host` header),
    requires HTTP 200 and checks the database and cache. The release checklist also covers admin and v9.2
    manager/artist login, a listener, an SSO account, playback, public share and radio.

The workflow **aborts** on a bad validation or suite job, a missing or failed backup, a failed
`migrate:status`/`migrate --pretend`, pending migrations, a failed bridge or empty report, pending
artwork on a non-local `images` driver, a source/destination collision, a failed artwork backup or copy, a
failed cache step, or a failed smoke test.

### Backup contract

```text
+----------------------------------------------------------------------+
| THE BACKUP RUNS ON THE HOST AND VERIFIES ITSELF                      |
| php artisan zapar:backup-database dumps with the app's configured    |
| connection and aborts the deploy when the dump is unusable.          |
+----------------------------------------------------------------------+
```

The command picks `mysqldump` or `pg_dump` from the configured driver and writes
`storage/app/backups/zapar-<timestamp>.sql.gz`. It checks the dump exit code, `gzip -t`, a minimum size and
the presence of `CREATE TABLE` before reporting success. It uses the application's database configuration,
so there is no backup secret to set. If the command fails, the deploy does not migrate.

Restoring the backup is an operational procedure, not a deploy step: keep the dump under
`storage/app/backups/` (or copy it off the server) and restore it by hand for a rollback.

### Legacy artwork

`zapar:upgrade-legacy-artwork` copies `public/img/storage/` onto the `images` disk and never deletes the
originals. It writes `storage/app/backups/legacy-artwork-<timestamp>.tgz` only when files are pending, and
only after `tar` verifies the archive; a second run with nothing pending does nothing. The originals are
the operator's to remove once the deploy is verified.

The command only migrates into a local `images` disk. With a non-local driver (for example `s3`) and
pending files it aborts the deploy: move the legacy media to the bucket by hand before retrying.

The `images` disk root is `public/storage/images`, which writes through the `public/storage` symlink into
`storage/app/public/`. The deploy creates `storage/app/public/images` before linking because `storage/app/public`
is not tracked in git: without the target, the link dangles and the disk's eager `mkdir` fails with ENOENT.
After linking, the deploy verifies `public/storage/images` exists and aborts otherwise.

`storage:link --relative` runs only when `public/storage` is missing, and `config:clear` runs before the
artwork step so the command does not read the previous deploy's cached `config.php`.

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
composer install --no-dev --optimize-autoloader --no-interaction
php artisan zapar:backup-database
php artisan migrate:status
php artisan migrate --force --pretend
php artisan migrate --force
php artisan migrate:status
php artisan zapar:upgrade-data --from=9.2 --report=storage/app/zapar-upgrade.json
mkdir -p storage/app/public/images
if [ ! -e public/storage ] && [ ! -L public/storage ]; then php artisan storage:link --relative; fi
if [ ! -d public/storage/images ]; then echo 'public/storage/images is not reachable'; exit 1; fi
php artisan config:clear
php artisan zapar:upgrade-legacy-artwork
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan zapar:smoke-test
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
| `GITHUB_TOKEN` | Downloads the `public-build` artifact | Automatic |

There are no backup or smoke-test secrets: both commands read the application's configuration. Configure
the GitHub `production` environment to allow only tags matching `zapar_v*`.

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

The production database started on `zapar_v9.2` (`.version` v9.1.1) and must reach the current schema without
losing a row. Migrations alone cannot: roles changed, consent moved to `consent_acceptances`, SSO passwords are
empty strings, settings were org-scoped and several zapar-only columns have no native destination. The bridge
runs **after** `migrate --force`:

```bash
php artisan zapar:upgrade-data --from=9.2 --report=storage/app/zapar-upgrade.json
php artisan zapar:upgrade-data --from=9.2 --dry-run --report=storage/app/zapar-upgrade-dry-run.json
```

| Domain | Rule |
|---|---|
| Roles | `ADMIN`→`ADMIN`; `MANAGER`→`MANAGER`; `MODERATOR`→`MANAGER`; `ARTIST`→`MANAGER`; `USER`→`USER` with the four management abilities. 29 managers in total. |
| Verified | Copies `users.verified` 1:1; the admin stays unverified. The bridge never recomputes it. |
| Users | `invited_by_id = NULL`, `invitation_accepted_at = created_at`, no soft-deleted users; empty SSO passwords become `NULL`. With no inviter, scoped management shows existing accounts only to Admin. |
| Content | Never rewrites `is_public`; 243 public / 9 private songs, 3 public radios and 3 public podcasts stay as they are. |
| Consent | 408 `user_consent_logs` become `consent_acceptances` with the current legal fingerprint. |
| Settings | The eight keys map to the current registry; unknown keys are copied to `legacy.*`; no setting is deleted. |
| Media | Paths are preserved. Missing local files are counted in the report, never moved. |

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
Before the first data-migrating release, OBS-09 runs the same order against a copy of production: backup,
restore test, `migrate`, `zapar:upgrade-data --dry-run`, parity report and login. The release does not ship
until it is green; a deploy that fails after the backup leaves the server stopped with instructions to
restore it, never to attempt a partial rollback.

