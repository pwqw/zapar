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
3. Confirm the data bridge rehearsal is green (OBS-09) and a verified backup exists.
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
with the tagged SHA:

1. Aborts before touching the host if `DB_BACKUP_COMMAND` or `HEALTHCHECK_URL` is missing.
2. `git reset --hard <tag sha>` on the server (SHA-pinned, not branch tracking); the SHA must be an
   ancestor of `origin/main`.
3. `rsync` of `public/build` assets.
4. Mandatory verified database backup; the deploy aborts if it fails.
5. `composer install --no-dev -o`.
6. `php artisan migrate --force`, after `migrate:status` and `migrate --pretend`.
7. `php artisan zapar:upgrade-data --from=9.2 --report=storage/app/zapar-upgrade.json`; the deploy
   aborts if the bridge fails or leaves no report.
8. Cache config, routes and views; `queue:restart`.
9. Smoke test against `HEALTHCHECK_URL`.

The deploy uses `environment: production` (allowed only for `zapar_v*` tags) and
`concurrency: deploy-production`.

## Verifying the deploy

After the deploy completes, verify:

- The deployed SHA matches the tag: `git rev-parse HEAD` on the server.
- Smoke test passes (health endpoint).
- No pending migrations: `php artisan migrate:status` shows none.
- `storage/app/zapar-upgrade.json` exists and the parity report is on record.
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

For the database, restore the verified backup. Never run `php artisan migrate:rollback` in
production.

## Hard rules

- Never run `php artisan koel:release` — that is upstream Koel only.
- Never move, delete or reuse a release tag.
- Never deploy from a branch or from `main`; only a validated tag deploys.
- A push to `main` runs the full suite but never deploys; only a validated tag deploys.
- The deploy is pinned by SHA and requires a verified backup.
- Never run `php artisan migrate:rollback` in production; restore the backup instead.
