---
name: Zapar Deploy
description: Use when validating a zapar release tag, triggering or monitoring the production deploy, pinning a SHA, or rolling back a zapar release.
---

# Zapar Deploy

Production deploys only from a validated annotated tag on `main`. A push to `main` runs the full
suite and deploys nothing; `integration/dev` is retired.

## Before shipping

1. Confirm `.version` matches the release (`vX.X.X` without the leading `v`).
2. Confirm `main` has the delivery merged and the full gates are green.
3. Confirm the data bridge rehearsal is green (OBS-09, `--profile=rehearsal`) and the server can run
   `zapar:backup-database` with its configured connection and dump tool.
4. Cut the annotated tag locally and leave the push to the release owner:

```bash
git switch main
git pull --ff-only
git tag -a zapar_vX.X.X -m "zapar vX.X.X"
git push origin zapar_vX.X.X
```

For a fix after the base tag, use the next `zapar_vX.X.X-Y` (`Y` = 1, 2, …). The base tag must
already exist, the tag must be annotated, its commit must be an ancestor of `main`, and `X.X.X` must
equal `.version`. The old `zapar-vN-YYYY-MM-DD` scheme never triggers a deploy.

Pushing the tag requires human approval (the `ask` permission in `.opencode/opencode.json`).

## What the deploy does

`deploy-tag.yml` validates the tag, runs the full suite (guards, backend on SQLite/PostgreSQL/
MariaDB, frontend tests, lint, static analysis), builds `public/build` and calls `deploy-ssh.yml`
with the tagged SHA. On the host it:

1. `git reset --hard <tag sha>` (SHA-pinned, not branch tracking); the SHA must be an ancestor of
   `origin/main`.
2. `rsync` of `public/build` assets.
3. `composer install --no-dev -o`.
4. `php artisan zapar:upgrade-data --from=9.2 --preflight`; it validates the base before migrating, and a
   non-legacy database returns `nothing_to_do`.
5. `php artisan zapar:backup-database`; it dumps with the configured `mysqldump`/`pg_dump` to
   `storage/app/backups/zapar-<timestamp>.sql.gz` and aborts if the dump fails its verification.
6. `php artisan migrate --force`, after `migrate:status` and `migrate --pretend`, then a re-check that no
   migration is `Pending`.
7. `php artisan zapar:upgrade-data --from=9.2 --profile=production --report=storage/app/zapar-upgrade.json`;
   the deploy aborts if the bridge fails or leaves no report.
8. Creates `storage/app/public/images` before `storage:link --relative` (only when the link is missing) and
   aborts if `public/storage/images` is unreachable; clears the previous cached config with `config:clear`,
   then runs `php artisan zapar:upgrade-legacy-artwork`. The
   command takes a compressed backup under `storage/app/backups/` only when files are pending, copies the
   v9.2 artwork onto the `images` disk and keeps the originals in place. With a non-local `images` driver
   and pending artwork the deploy aborts, so move the media to the bucket by hand first.
9. Cache config, routes and views; `queue:restart`.
10. `php artisan zapar:smoke-test`: it requests `APP_URL` (falling back to `127.0.0.1` with a `Host` header),
    requires HTTP 200 and checks the database and cache.

There are no backup or health-check secrets; the commands read the application's configuration. The deploy
uses `environment: production` (allowed only for `zapar_v*` tags) and `concurrency: deploy-production`.

## Verifying the deploy

After the deploy completes, verify:

- The deployed SHA matches the tag: `git rev-parse HEAD` on the server.
- `php artisan zapar:smoke-test` passes.
- No pending migrations: `php artisan migrate:status` shows none.
- `storage/app/zapar-upgrade.json` exists and the parity report is on record.
- The backup exists under `storage/app/backups/`.
- Login of the admin, manager, artist, listener and SSO accounts; song playback, public share and
  radio still work.

## Rollback

Deploy the previous tag's SHA again through `deploy-ssh.yml` (`workflow_dispatch` with that SHA and
the `build_run_id` of a run that produced its assets). A new `-Y` tag is also valid. Do not rewrite
`main`'s history and never move a published tag.

```bash
# get the previous tag commit
git rev-parse zapar_vX.X.X
# deploy it with workflow_dispatch: sha=<commit>, build_run_id=<run with public-build>
```

For the database, restore the dump under `storage/app/backups/`. Never run
`php artisan migrate:rollback` in production.

## Hard rules

- Never run `php artisan koel:release` — that is upstream Koel only.
- Never move, delete or reuse a release tag.
- Never deploy from a branch or from `main`; only a validated tag deploys.
- A push to `main` runs the full suite but never deploys; only a validated tag deploys.
- The deploy is pinned by SHA and takes its own verified backup before migrating.
- Never run `php artisan migrate:rollback` in production; restore the backup instead.
