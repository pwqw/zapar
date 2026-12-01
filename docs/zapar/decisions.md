---
description: Short architecture decision records for the zapar fork - ACL and scoped account management, private-by-default content, the 18-layer stack, Polar checkout, self-registering modules and the consent gate.
---

# Decisions (short ADRs)

Each entry separates what is **verified in the tree** from the decision it records. A superseded entry
stays for history and names the ADR that replaced it.

```text
ADR  layer                      invariant
---  -------------------------  ------------------------------------------
1    feat/acl                   upstream roles and five permissions
2    feat/acl + verified        private by default; verified publishes
3    -                          no fork backfill, schema defaults only
4    retired by 13              -
5    -                          audio comes from upstream
6    -                          6e4307416 stays out of main
7    retired by 13              -
8    layer 0                    page and code in the same commit
9    retired by 13              GitHub is the only forge
10   layer 0 contract           a module owns its files
11   feat/consent               re-acceptance only, never retro-block
12   feat/acl                   management scoped by invited_by_id
13   all                        the tip tree is the invariant
14   central                    Polar sells, Lemon Squeezy validates
```

## ADR 1 — ACL aligned with upstream, no custom roles

**Context.** The fork came from a Koel with `MANAGER` and `ARTIST` roles and a permission scheme upstream removed.

**Decision.** Upstream's roles stand: `ADMIN`, `MANAGER` (Plus-only), `USER`, `GUEST`, with its five permissions. A migration gives `USER` the four management abilities (`MANAGE_USERS`, `MANAGE_SONGS`, `MANAGE_RADIO_STATIONS`, `MANAGE_PODCASTS`); `MANAGE_SETTINGS` stays Admin-only and `Role::default()` stays `USER`. `SongPolicy`, `AlbumPolicy` and `ArtistPolicy` honor `MANAGE_SONGS` on Plus. No `MODERATOR` exists.

**Consequences.** Any authenticated `USER` manages peers and content without Plus; a role still assigns only at or below its own level. `MANAGER` works on Plus but is no longer needed, and Community rejects it in `Role::assertAvailable()`. `verified` is orthogonal and Admin-only. See `features/01a-acl.md`.

## ADR 2 — `verified` as a requirement for public content; private by default

**Context.** Uploads must not be exposed from the start, and upload stays open to everyone.

**Decision.** Songs and radio stations carry `is_public` and start private; albums, artists and playlists have no visibility column. Podcast episodes are the documented exception, public because their RSS is public, with access by subscription. Publishing needs `users.verified = true`.

**Consequences.** A new user uploads but cannot publish until an admin verifies them. Upstream has no per-user private content, so a migrating installation must decide what to do with what is already public. See ADR 3.

**Note.** Upstream's scanning paths enforce it: `koel:scan`/`koel:sync`, media-path rescan, upload (opt-in `make_uploads_public`) and the S3-Lambda callback create songs with `is_public = false` and never reset existing visibility.

```text
+----------------------------------------------------------------------+
| EVERY SCAN PATH STARTS PRIVATE                                       |
| New songs land with is_public = false, and no path resets a value    |
| that already exists; koel:scan --public is the only opt-in.          |
+----------------------------------------------------------------------+
```

## ADR 3 — Conservative backfill

**Context.** v9.2 already carries `users.verified`, and `is_public` exists upstream.

**Decision.** No fork backfill. `2026_11_30_120000_add_verified_to_users_table` adds `verified` with `default(false)` and skips the column on v9.2, and the bridge copies 1:1. `is_public` comes from the column migrations with `default(false)`; pre-existing content keeps the schema's state.

**Consequences.** Public content in a live installation appears private to every unverified user after deploy.

```text
+----------------------------------------------------------------------+
| THIS IS THE COSTLIEST DECISION                                       |
| After deploy, existing public content looks private to every         |
| unverified user. Review it before the first production deploy.       |
+----------------------------------------------------------------------+
```

## ADR 4 — Consolidation lives in the branch that causes it

**Superseded by ADR 13.** The 23 v1 features ran in parallel and several migrations shared a timestamp or a table, so fixes went on the branch that caused them; there was no `release` assembly step and no delta branch. A cross-cutting fix was reviewed with the change that motivated it; a linear stack has no integration branch to consolidate onto.

## ADR 5 — Discarded features and commits

**Context.** Part of the port was covered by upstream or went obsolete when the ACL was redone.

**Decision.** Features upstream already solved are dropped, as are two audio commits from 2026-05-16: `24febf5d6` (`refactor(audio): mobile robustness and DRY in playback services`) and `d827c2acb` (`revert(audio): playableStore align getSourceUrl to upstream, and a tsconfig.json updated`).

**Consequences.** Playback uses upstream's implementation; both commits are reachable only through `zapar_v9.2` and are not a planned layer. The discarded v1 work **did** fix Google sign-in without an avatar, so the old claim that upstream covers it was never verified; the SSO layer keeps avatars in sync. See `features/01d-google-sso.md`.

## ADR 6 — Known gap: `6e4307416` is not in `main`

**Context and decision.** `feat(guards): enhance migration risk detection with new methods and tests` (`6e4307416`) was never ported; it is a conscious gap and stays out.

**Consequences.** `6e4307416` is reachable only through `zapar_v9.2`. The current guard, `scripts/guards/migration-risk-guard.mjs`, covers `app/Features/*/database/migrations/` and `database/migrations/`.

## ADR 7 — One PR per branch; `main` is the only integration point

**Superseded by ADR 13.** A v1 branch on its own was not always green, so each change was reviewed in a pull request and merged into `main`, the trunk and the base of the deployed tag; the merge was the delivery. ADR 13 replaces the review unit with the layer delta.

## ADR 8 — Documentation lives in `docs/zapar/` in the code tree

**Context.** An orphan branch was considered, to keep the code tree clean.

**Decision.** Documentation lives in `docs/zapar/`, beside the code: `01-platform.md` in the base corpus, each layer page (`features/NN-slug.md`) committed with the layer that owns the code.

**Consequences.** Real ancestry, relative links GitHub renders and continuity toward `main`, at the price of maintaining the docs on every upstream sync. The folder coexists with the VitePress site in `docs/`. Page and code are one commit, so a layer page never describes code it lacks.

## ADR 9 — Working model: a single trunk with GitHub as the only forge

**Superseded by ADR 13.** The forge rule stands; the branch, preview and upstream-merge mechanics do not.

**Context.** The fork ran a Feature-Branch Promotion Model with two permanent base levels and a `release` branch assembled by script; every platform edit cascaded, and `main` was documented as a mirror of `upstream/master` while also receiving promotions.

**Decision.** `main` is the trunk and production branch, and a validated annotated tag `zapar_vX.X.X` (or `zapar_vX.X.X-Y`) is the release and the only deploy trigger. GitHub is the **only forge** and GitHub Actions the **only CI**; the sole exception is the GitLab SSO logo in `OpenIDLoginButton.vue`. Zapar **does not** run `php artisan koel:release`.

**Consequences.** The model is written in `AGENTS.md` and `docs/zapar/workflow.md`, and `main` is no longer a mirror; ADR 13 replaces the synchronization and review mechanics.

## ADR 10 — Self-registering modules

**Context.** Each v1 branch edited the same central files (`routes/api.base.php`, `types.d.ts`, `SettingsScreen.vue`, `app/Models/User.php`), so every pair sharing one needed an alignment commit. ACL, auth and i18n, read by every feature, could not be isolated at all.

**Decision.** Every feature is a self-registering module. Layer 0 (`base/zapar`) holds the composition roots, the settings registry, the i18n core and the shell seams; each feature layer adds one module, owning `app/Features/<Module>/`, `resources/assets/js/features/<slug>/`, `tests/{Feature,Unit}/<Module>/`, its migrations, routes, settings group, `locales/{en,es}.json`, `guard/endpoints.json` and its page. A layer may touch a central file, and its page must declare it.

**Consequences.** ACL, consent, anonymous sessions, Google SSO, forced Plus and verified publishing are layers, not modules: their files are central and every feature reads them. A module owns its documentation and catalogs, merges its frontend catalog from `locales/`, and duplicates a little boilerplate (a provider, a `register.ts`) for the isolation, which `feature-modules.md` keeps small. The v1 and v2 implementations were discarded as superseded and their tags are gone, so neither has a recovery path; `v2-refactor.md` and this record are what remains of them.

## ADR 11 — The consent gate re-accepts; it does not retro-block

**Context.** The middleware read "pending" as "missing a current document", so an account with no rows was pending too. Pre-feature accounts, and those an admin creates through `POST api/users`, were blocked on their first mutation and told the terms had changed, for documents they had never seen.

**Decision.** The gate is re-acceptance only: it blocks a user with at least one row in `consent_acceptances` who is missing a current document, or whose fingerprint changed. Zero rows is not pending, so no block and no dialog on boot. Initial acceptance belongs to the account paths (`docs/zapar/features/01b-consent.md`): invitation acceptance, Google SSO and anonymous sessions require the single consent check. `POST api/consent/accept` writes both rows with the current fingerprint.

**Consequences.** Pre-feature accounts keep working, and nothing is recorded for them; the copy only reaches an account that already accepted, so it stays truthful. The gate is no longer the barrier for account creation, so a new signup path must require the check itself.

Removing the age document changed the fingerprint, computed over the legal URLs, texts and version, so every remaining acceptance is stale and users with a history re-accept once. A migration deletes the historical `AGE` rows and clears `legal_age_text`, and it is not reversible; the terms and privacy rows stay. No backfill: the distinction is a read of any existing row before the fingerprint comparison.

```text
+----------------------------------------------------------------------+
| ZERO ROWS IS NOT PENDING                                             |
| A pre-feature account is never blocked; the gate only asks an        |
| account that already accepted to accept again.                       |
+----------------------------------------------------------------------+
```

## ADR 12 — Account management is scoped by invitation, not by organization

**Context.** With the management abilities, every account could edit every account in the organization at its own role level. Upstream already records the inviter (`users.invited_by_id`) and the acceptance (`users.invitation_accepted_at`).

**Decision.** A non-Admin sees only the accounts whose `invited_by_id` is its own id; an Admin sees every account. A non-Admin edits name and role only before `invitation_accepted_at`; after the first login the account is read-only for the inviter. Email, password and `verified` stay Admin-only. Deletion is logical: `2026_11_30_140000_add_soft_deletes_to_users_table` adds `users.deleted_at`, tokens are revoked and the content is kept. The last Admin is never deleted. Invitations keep the inviter, the seven-day token and the consent gate, and gain a pending cap and a per-user throttle. Accounts with `invited_by_id = NULL` predate the layer and only an Admin sees them.

**Consequences.** `accepted_at` in the product language is `invitation_accepted_at`; the first login stamps it for directly created accounts, and the migration backfills active accounts with `created_at`. Soft deletion turns a queued hard delete into an immediate logical one, so the content cleanup in `UserObserver` runs only on `forceDelete`, keeping revocation and pruning honest without touching a deleted user's songs. The data bridge (OBS-09) must preserve `invited_by_id`, `invitation_accepted_at` and `deleted_at`, and assign the historic accounts to an Admin. See `features/01a-acl.md`.

## ADR 13 — `main` is a linear 18-layer stack

**Context.** The v2 model reviewed a feature as a branch and measured purity from `git merge-base main <branch>`, keeping the review unit apart from the tree and moving the base on every rebase. The final tree is a product assembled on upstream v10, not a set of independent branches.

**Decision.** `main` is one linear history: `base/zapar` plus 17 feature commits, 18 in total on `upstream/master`. Each commit is a layer and its tip is the review anchor. A layer is reviewed by its own delta:

```bash
git diff feat/streaming~1..feat/streaming
```

`merge-base main <anchor>` returns the anchor itself, so it is not a review metric. A change is written into the layer that owns it and the later layers are rebuilt on top, with the final tree as the invariant. A new module is appended as a new layer with its page and its `guard/endpoints.json` entry, and a layer may touch a central file as long as its page declares it.

**Consequences.**

- Anchors are local review refs; `origin` receives `main` and release tags only.
- `integration/dev` is retired: no preview branch, no PR-per-feature, no rebase cascade.
- Upstream is absorbed with `git rebase --update-refs upstream/master`, never with a merge; `--update-refs` moves the 18 anchors with `main`.
- After every rebase the six v9.2 i18n values must be reapplied: `sidebar.radio`, `users.deleteConfirm`, `users.deleted`, `screens.unknownAlbum` and `screens.unknownArtist` in `resources/assets/js/locales/{en,es}.json`, and `anonymous.user_name` in `app/Features/Auth/resources/lang/{en,es}/anonymous.php`. A rebase silently restores upstream's wording.
- The gates run after the rebase; the tag validation and the SHA-pinned deploy are unchanged.
- Purity means the delta is declared and reviewed, not that a commit avoids central files.

**Supersedes.** ADR 4, ADR 7 and ADR 9, and the branch mechanics of ADR 10; the module contract stands.

## ADR 14 — Polar is the checkout; Lemon Squeezy remains the license server

**Context.** The fork sells Koel Plus through Polar while the license API is still Koel's Lemon Squeezy store; leaving the two implicit made older docs describe a checkout that no longer exists.

**Decision.** The purchase link is a Polar checkout URL hardcoded in `resources/assets/js/components/koel-plus/KoelPlusModal.vue:48`. The license server stays `https://licenses.koel.dev/v1/` through `App\Http\Integrations\LemonSqueezy\LemonSqueezyConnector:16`, called by `App\Services\License\LicenseService`, and `config/lemonsqueezy.php:4` pins `store_id = 62_685`, which `LicenseService::activate()` checks against the API response. The only license route is `POST /api/licenses/activate` (`routes/api.base.php:335`); there is no webhook, no `window.Polar`, and `loadLemonSqueezy()` does not exist in `resources/assets/js`.

**Consequences.** Polar sells, the Lemon Squeezy license server validates, and the modal's activation form takes an existing key. `isForced` in `resources/assets/js/composables/useKoelPlus.ts` survives and marks a `FORCE_PLUS_LICENSE` installation. `UiSurface::PLUS_UPGRADE` gates the entry points outside the modal (`BtnUpgradeToPlus.vue:3`, `Sidebar.vue:144`, `AboutKoelModal.vue:32`) but never the modal, which renders the Polar purchase button and toggles to the activation form with no flag check.
