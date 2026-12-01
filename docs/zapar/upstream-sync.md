---
description: How to rebase the 18-layer stack onto a new upstream/master, resolve each conflict once, reapply the six i18n values and run the gates.
---

# Sync with upstream

`main` never absorbs `upstream/master` with a merge; the stack rebases. `--update-refs` moves the 18
anchors with `main`: still linear, each layer keeps its delta. No cascade, no preview branch, no
per-feature rebase, because the layers are the stack's commits.

```bash
git fetch upstream
git switch main
git rebase --update-refs upstream/master
```

```text
upstream/master   A --- B --- C --- D
                                     |
main              X --- Y --- Z      |   18 layers, one commit each
                                     v
        git rebase --update-refs upstream/master
                                     |
                                     v
upstream/master   A --- B --- C --- D
                                     |
main              X' --- Y' --- Z' --+   same layers, new SHAs
                     ^
                     |
        a conflict is resolved once, in the layer being replayed;
        every later layer inherits that resolution
```

| What | What the sync does to it |
|---|---|
| `upstream/master` | Fetched with `git fetch upstream`. |
| The 18 anchors | Move with `--update-refs`; their SHAs change. |
| `main` | Ends at the tip of the rebased stack. |
| Published tags | Never touched. |

## The procedure

1. Fetch upstream and rebase:

   ```bash
   git fetch upstream
   git switch main
   git rebase --update-refs upstream/master
   ```

2. Resolve each conflict in the layer being replayed with `git add` and `git rebase --continue`. The
   conflict is resolved **once**; later layers inherit it. Never per consumer, never on a separate
   branch: there are no feature branches.
3. Reapply the six i18n values the rebase may have lost (see *The six i18n values*), in the layer
   that owns each file, not as a loose patch.
4. Rebuild the stack with the values folded into their layers (see [`workflow.md`](workflow.md) §5);
   it must still have 18 commits and the expected tip tree.
5. Run the gates (see *Verification and release*).
6. Publish `main` and, when it is time, cut the release tag.

## The six i18n values

The rebase can overwrite these strings with upstream's version. They are the ones Zapar keeps from
v9.2:

| Key | `en` | `es` | Owning file |
|---|---|---|---|
| `sidebar.radio` | `Radio` | `Radio` | `resources/assets/js/locales/{en,es}.json` |
| `users.deleteConfirm` | `Unperson {name}?` | `¿Eliminar a {name}?` | `resources/assets/js/locales/{en,es}.json` |
| `users.deleted` | `User "{name}" deleted.` | `Usuario "{name}" eliminado.` | `resources/assets/js/locales/{en,es}.json` |
| `screens.unknownAlbum` | empty | empty | `resources/assets/js/locales/{en,es}.json` |
| `screens.unknownArtist` | empty | empty | `resources/assets/js/locales/{en,es}.json` |
| `auth::anonymous.user_name` | `strange being` | `extraño ser` | `app/Features/Auth/resources/lang/{en,es}/anonymous.php` |

The first five belong to `base/zapar`; `feat/anonymous-sessions` completes the `Auth` lang. Reapply
them there and rebuild, so each delta stays as its page declares.

## What to expect and how to resolve it

| Area | What collides | What to do |
|---|---|---|
| Scaffolding | Docker, CI, Makefile, guards, `docs/zapar/`, `AGENTS.md` | Keep the fork's version; it is the whole point of the scaffolding. |
| Platform (`base/zapar`) | `app/Http/Middleware/`, `types.d.ts`, `router.ts`, `app.ts`, i18n, shared resources | Port the upstream change into layer 0 and keep the fork's behavior. When a seam is missing, add it in layer 0. |
| `User` and policies | `base/zapar` rewrites them; `feat/acl`, `feat/anonymous-sessions`, `feat/google-sso` and `feat/verified-publishing` edit their own | In the layer that owns the colliding line (see [`mapping.md`](mapping.md) §6). |
| Modules | A module's routes, migrations, views or screens | Keep the module's behavior; prefer a seam in layer 0 over an upstream edit inside the module. |
| `app/Features/Auth/` | Consent, anonymous session and SSO share the module | Resolve in the layer that introduced the file: `feat/consent`, `feat/anonymous-sessions` or `feat/google-sso`. |
| i18n catalogs | `resources/assets/js/locales/*.json` and the `Auth` langs | Reapply the six values from *The six i18n values* in their layer. |

Because the stack is built cumulatively, an upstream change to a file several layers read is
resolved once, in the owning layer, and later layers see it on replay. No merge on `main` to
redistribute afterwards. The old principle holds: resolve once, in the layer being replayed.

## Verification and release

```bash
git log --oneline --first-parent upstream/master..main | wc -l    # 18
git diff feat/streaming~1..feat/streaming  # layer delta unchanged

make test
composer cs
composer lint
composer analyze
pnpm run check
pnpm run guard:all
pnpm run test:guards
pnpm run build
```

A sync ends with an annotated tag on `main` (see [`workflow.md`](workflow.md) §8). If upstream
changed `.version`, the new tag must equal that value without the `v`; otherwise cut the next
`zapar_vX.X.X-Y`. No promotion step, no `release` branch.

Two warnings:

- **The rebase moves the anchors.** Any layer SHA cited in docs or a report goes stale; never cite a
  SHA that does not exist.
- **The conflict is resolved once.** The old cascade resolved it at every level; the stack resolves
  it in the layer being replayed and the rest inherit it.
