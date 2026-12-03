---
description: How the 19-layer Zapar stack is organized, reviewed, synced with upstream and released - local anchors, declared delta, rebase, annotated tag and rollback.
---

# Workflow: the 19-layer stack

`main` is a linear stack of 19 commits over `upstream/master`. Each commit is a layer, each tip is a
local review anchor, and a change enters its owning layer; only a validated annotated tag deploys.

## 1. The stack

| # | Anchor | What it delivers |
|---|---|---|
| 0 | `base/zapar` | The platform: contracts, discovery, settings, i18n, guards, environment, rewritten policies, `User`, base routes, catalogs and module stubs. |
| 1 | `feat/acl` | Executable ACL and private-by-default visibility. |
| 2 | `feat/consent` | Legal consent with a single acceptance and immutable history. |
| 3 | `feat/anonymous-sessions` | Anonymous sessions limited to public content. |
| 4 | `feat/google-sso` | Google SSO with prior consent. |
| 5 | `feat/forced-plus` | `FORCE_PLUS_LICENSE`: every installation resolves as Plus. |
| 6 | `feat/verified-publishing` | Only verified accounts publish. |
| 7 | `feat/encyclopedia` | Encyclopedia module per artist and album. |
| 8 | `feat/streaming` | Radio straight from the station host. |
| 9 | `feat/welcome-message` | Configurable greeting over the login form. |
| 10 | `feat/embedded-pages` | Public pages embedded from external sources. |
| 11 | `feat/branding` | Visual identity per installation. |
| 12 | `feat/my-songs` | Own-songs screen with queue and pagination. |
| 13 | `feat/demo-seeders` | Demo libraries for operators. |
| 14 | `feat/promo-banners` | Promo banners in the About modal or the footer. |
| 15 | `feat/remove-plus` | Hides the commercial surface without disabling Plus. |
| 16 | `feat/share-metadata` | Canonical links, Open Graph and Twitter Card. |
| 17 | `feat/login-cover` | Brand cover beside the login. |
| 18 | `feat/google-mobile-sso` | Google sign-in for the Android app. |

`base/zapar` is not scaffolding alone: it rewrites the policies, `app/Models/User.php`, base routes and
catalogs, and stubs what later layers complete. It is not executable by itself; the table is in
dependency order.

## 2. The anchors

Anchors stay local: `origin` receives `main` and the release tags. A layer never takes a second
commit, or the review diff stops being the whole delta; to change it, rewrite the commit and rebuild
(§5). A layer is never another branch's base: no per-feature, fix or chore branch is merged later.
`integration/dev` is retired: no preview branch. Tests and lint run on `pull_request` and
`workflow_dispatch`, `pipeline.yml` runs the full suite on every push to `main`, and release is a
validated tag (§8).

## 3. Reviewing a layer

A layer's delta is the diff against the layer below:

```bash
git diff feat/streaming~1..feat/streaming
git diff base/zapar~1..base/zapar        # ~1 of layer 0 is upstream/master
```

Never `merge-base` with `main`: at the tip, an anchor's merge base is the anchor itself and the diff
is empty. `~1` always points at the previous layer, `base/zapar` included.

A review checks two things: the diff holds only what the layer owns and its page declares, and the
page lists every central touched, with the reason. The generated record is in
[`layers.json`](layers.json) and [`layers.upstream.json`](layers.upstream.json).

| Check | How |
|---|---|
| The delta belongs to the layer | `git diff <anchor>~1..<anchor> --stat` |
| The centrals are declared | The layer page and both manifests ([`layers.json`](layers.json), [`layers.upstream.json`](layers.upstream.json)) |
| No content from later layers | The diff must not introduce a module that belongs to a later layer |
| The contracts stay complete | Routes, settings, abilities and i18n listed on the page |
| Tests live where they belong | `tests/Feature/<Module>/`, `tests/Unit/<Module>/` or the area the layer changes |

## 4. Where a change enters

| The change is... | Enters | How |
|---|---|---|
| Behavior or UI of an existing module | The layer owning the module | Rewrite that layer and rebuild the stack. |
| A transversal capability (ACL, consent, anonymous, SSO, Plus, verified publishing, streaming, login cover) | The layer that introduced it | Rewrite that layer; the central files it touches are declared on its page. |
| A new seam with no consumers | `base/zapar` | Layer 0 exposes the contract; then rebuild the stack. |
| A new module | A new layer at the end of the stack | Provider, routes, migrations, `guard/endpoints.json` and its own page. |
| A fix to existing behavior | The layer owning the behavior | No fix layer and no fix branch. |
| An operational documentation change | `base/zapar` | Layer 0 carries **all** of `docs/zapar/` - the operational documents and pages `00` and `01`; later layers add only their own page (`01a` and `01f` included). |
| A new `upstream/master` | Not a layer | Rebase the whole stack; see [`upstream-sync.md`](upstream-sync.md). |

```text
change
  |
  v
+---------------+  yes   +-----------------------------------------+
| owning layer? | -----> | rewrite it, replay later layers, verify |
+---------------+        +-----------------------------------------+
  | no
  v
append a new module layer at the tip
```

A central touched by a layer is not a violation: the stack is cumulative and the base is a minimum;
an undeclared central is. See [`feature-modules.md`](feature-modules.md) §7.

## 5. Rebuilding the stack

1. Identify the layer that owns the change (§4).
2. Rewrite that layer's commit with the whole change.
3. Replay the later layers on top, in order, without reordering or merging them.
4. Verify the new tip is the old tip plus the intended change:

   ```bash
   git log --oneline --first-parent upstream/master..main   # 19 commits
   git diff <old-main> <new-main>                           # only the intended change
   ```

5. Review each rewritten anchor with `git diff <anchor>~1..<anchor>`.

```text
target tree = old tip + the intended change
   |
   v
[1] find the owning layer (section 4)
   |
   v
[2] rewrite that layer's commit
   |
   v
[3] replay the later layers, in order
   |
   v
[4] verify: the new tip equals the target tree
```

Anchors change SHA on a rebuild, which is fine because they are local. A published tag never moves:
ship the change as the next `zapar_vX.X.X-Y`.

## 6. Syncing with upstream

`main` never merges `upstream/master`: rebase the stack, let `--update-refs` move the 19 anchors,
resolve each conflict once in the layer being replayed, then reapply the six i18n values and run the
gates. See [`upstream-sync.md`](upstream-sync.md).

## 7. Hard rules

- A change enters the layer that owns it; no per-feature work branches.
- An anchor is not another branch's base and takes no extra commits.
- Anchors are not published; `origin` receives `main` and the release tags.
- Each layer's delta is declared on its page, central files included.
- `main` does not deploy: a validated tag triggers the deploy.
- A published tag does not move; a fix is a new `-Y`.
- `php artisan koel:release` is never run; that command belongs to upstream Koel.
- Never cite a SHA that does not exist in the repository.

## 8. Release

```bash
git switch main
git log -1 --format='%H %s'
# confirm .version is the version being released
git tag -a zapar_vX.X.X -m "zapar vX.X.X"
git push origin zapar_vX.X.X
```

| Rule | Detail |
|---|---|
| Format | `zapar_vX.X.X`, or `zapar_vX.X.X-Y` for a fix. |
| `.version` | `X.X.X` must equal `.version` without the `v`. In this tree `.version` is `v10.0.0` and comes from Koel: do not edit it by hand. |
| Type | Annotated, on `main`; a release is never a branch. |
| Ancestry | The tagged commit must be an ancestor of `main`. |
| Sub-version | `-Y` requires the base tag to exist and `Y` to be the next integer. |
| Immutability | A published tag never moves and is never deleted; moving or deleting it does not deploy. |
| Pin | The deploy uses the tag's SHA, not the name `main`. |
| Deploy | `deploy-tag.yml` validates, runs the suite, builds and calls `deploy-ssh.yml` with `sha: ${{ github.sha }}`. |

`scripts/ci/release-tag.mjs` checks pattern, `.version`, annotated object, ancestry and `-Y` order
before any test, build or server access; if it fails, nothing deploys.

The deploy installs dependencies, runs `php artisan zapar:upgrade-data --from=9.2 --preflight`, takes the
on-host backup with `php artisan zapar:backup-database`, runs `php artisan migrate --force`, then the bridge
with `--profile=production`, rebuilds the caches and runs `php artisan zapar:smoke-test`; see
[`deploy.md`](deploy.md).

## 9. Rollback

- **Code:** redeploy the previous tag's SHA through `deploy-ssh.yml` by `workflow_dispatch`, passing
  its `sha` and the `build_run_id` that built its assets; the workflow checks the artifact against
  that SHA. A new `-Y` is valid too; a published tag never moves. Never `git reset --hard` `main`.
- **Database:** never `php artisan migrate:rollback` in production. To revert, restore the dump under
  `storage/app/backups/` (see [`deploy.md`](deploy.md)).
- **Bridge:** a failure before the commit rolls the whole transaction back. Do not delete the
  `settings` marker to force a second run.
- **No backup, no rollback:** the deploy takes its own dump with `php artisan zapar:backup-database` before
  migrating and aborts if the dump fails; restore that dump from `storage/app/backups/`.

## 10. References

- [`feature-modules.md`](feature-modules.md): module contract, seams and declared delta.
- [`mapping.md`](mapping.md): the 19 layers and the files each one owns.
- [`testing.md`](testing.md): gates and test environments.
- [`upstream-sync.md`](upstream-sync.md): rebasing on a new `upstream/master`.
- [`deploy.md`](deploy.md): deploy contract, variables and checklist.
- [`decisions.md`](decisions.md): accepted architectural decisions.
