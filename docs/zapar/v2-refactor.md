---
description: Historical record of the v2 refactor that made zapar features self-registering modules - the old branch map, why ACL and i18n were platform, and the two-level base the stack retired.
---

# v2 refactor: feature modules

**Historical record.** The v2 refactor introduced self-registering modules and a two-level base
(`00` scaffolding, `01` platform). That base is retired: `main` is now a linear stack of 19 layers
(ADR 13) and the bootstrap branch names are gone, so nothing below is procedure today. The module
contract still holds; see [`feature-modules.md`](feature-modules.md) and ADR 10 and ADR 13 in
`decisions.md`.

## History

The refactor replaced the v1 branch series with **self-registering feature modules**. A v1 feature
was a branch that edited central files (`routes/api.base.php`, `types.d.ts`, `SettingsScreen.vue`,
`app/Models/User.php`), and the edits met on an integration branch. A v2 feature is a directory
under `app/Features/` and `resources/assets/js/features/` that registers itself, while the platform
owns every seam it plugs into.

The state recorded here is **2026-11-25**; no branch name below is part of the stack.

## Branch map

Two levels on the v1 scaffolding, then one branch per module:

```text
v2 - two-level base                 now - linear 19-layer stack
main                                upstream/master
 |                                   |
 +- feat/zapar-00-scaffolding        +-  0  base/zapar
 |   |                               +-  1  feat/acl
 |   +- feat/zapar-01-platform       ...
 |       |                           +- 17  feat/login-cover
 |       +- feat/zapar-02..08        |
 |                                   main  tip of the stack
 +- release  assembled by script
```

| NN | Branch | Old branches folded in |
|---|---|---|
| 00 | `feat/zapar-00-scaffolding` | `00` scaffolding |
| 01 | `feat/zapar-01-platform` | `01` acl-ispublic, `02` anonymous-role, `03` album-song-public, `04` podcast-ownership, `05` radio-publish-visibility, `06` content-legal-page, `07` google-sso-mobile, `10` i18n, `16` google-domain-restriction, `18` fix-google-no-avatar, `20` sqlite-test, `22` cover-song-image, `23` plus-license-env, `24` misc-fixes |
| 02 | `feat/zapar-02-encyclopedia` | `08` custom-encyclopedia |
| 03 | `feat/zapar-03-streaming` | `09` direct-radio-streaming |
| 04 | `feat/zapar-04-welcome` | `14` welcome-message |
| 05 | `feat/zapar-05-google-doc` | `15` google-doc-page-mgmt |
| 06 | `feat/zapar-06-branding` | `13` highlight-color, `19` branding-favicon, `21` shareable |
| 07 | `feat/zapar-07-my-songs` | `25` my-songs |
| 08 | `feat/zapar-08-seeders` | `17` seeder-devsettings |

Old `11` (Docker/Vite/Makefile) and `12` (agents and CI) were already absorbed by the v1 `00`
scaffolding. The v2 number was the merge order; work branches used the refactor's starting numbers,
so most did not match.

## Why two levels

| Level | Holds | Why it was its own level |
|---|---|---|
| `00` scaffolding | Docker, Vite, Makefile, CI workflows, guards, branch scripts, `docs/zapar/`, `AGENTS.md`, `.opencode/` | It was the only branch allowed to override upstream root files and contained nothing product-specific, so it stayed reusable outside zapar |
| `01` platform | Composition roots, module discovery, i18n core, ACL, auth, settings registry, endpoint/route guard changes | It held the product decisions; keeping it separate from `00` meant the infrastructure could be reused and the platform replaced without touching it |
| `02..08` features | One module each | Isolation, enforced by the purity guard |

A feature forked from `feat/zapar-01-platform`, which already contained `00`: no `00` merge into a
feature, no third base. `git diff feat/zapar-01-platform..<branch>` was the purity metric and
`git log --merges feat/zapar-01-platform..<branch>` had to be empty.

## Why ACL and i18n are platform

Both were v1 branches (`01` and `10`) and both sat on the platform (`01`), because neither could be
a module: the files they need are central by definition.

| | ACL | i18n |
|---|---|---|
| Central files it needs | `app/Policies/` (central prefix), `app/Models/User.php`, `app/Enums/Acl/*`, `app/Http/Resources/UserResource.php`, `app/Http/Middleware/`, `routes/api.base.php` | `resources/assets/js/app.ts`, `resources/assets/js/i18n.ts`, `types.d.ts`, `resources/views/base.blade.php`, `bootstrap/app.php`, `resources/lang/` (central prefix) |
| Why it cannot be a module | Policies are resolved by class name by Laravel; every feature's authorization reads the same roles and abilities | The `vue-i18n` plugin, the locale middleware and the shared catalog are installed once, before any module registers |
| Who depends on it | Every feature that shows or hides content, every endpoint behind `auth`, the whole front end through `usePolicies()` | Every feature's strings, every screen that renders a label |
| Where it lives | `database/migrations/` plus the policy, enum and model edits in the ACL layer | `i18n.ts`, `locales/{en,es}.json`, `SetLocaleFromBrowser`, the `@stack('head')` and `window.KOEL.locale` in `base.blade.php` |

The rule: **a seam many features need is platform, even when the capability belongs to one feature**.
ACL and i18n are the two cases where capability and seam are the same thing. In the final stack both
live in their own layers, and every layer reads them.

Old `03`, `04` and `05` (album/song, podcast and radio visibility) sat on the platform for the same
reason: part of the ACL model, touching the same policies. `20` sqlite-test, `22` cover-song-image,
`23` plus-license-env and `24` misc-fixes were test infrastructure, a shared model observer and
image pipeline, configuration, and cross-cutting safety fixes, so they folded into `01`.

## What the platform branch contained

| Area | Seam | Files |
|---|---|---|
| Backend discovery | `glob(app/Features/*/FeatureServiceProvider.php)`, abstract providers filtered, appended to the framework list | `bootstrap/providers.php` |
| Module contract | Migrations, namespaced views and translations, `api`/`web` routes, `settingGroups()`, `bootFeature()` | `app/Features/Support/FeatureServiceProvider.php` |
| Settings | Registry and contract; `SettingService::settingGroup()` / `updateSettingGroup()` | `app/Settings/`, `app/Services/SettingService.php`, `app/Providers/AppServiceProvider.php` |
| Frontend contract | `FeatureModule` type and eager glob registration before `createApp()` | `features/contract.ts`, `registerHooks.ts`, `app.ts` |
| Filters | 17 filters; `LIBRARY_SIDEBAR_ITEMS` added for modules | `config/hooks.ts`, `router.ts`, `MainContent.vue`, `SettingsScreen.vue`, `SidebarYourLibrarySection.vue`, `usePolicies.ts` |
| Localized sidebar | Module items carry `labelKey` instead of `label` | `SidebarYourLibrarySection.vue` |
| Hook slots | `login.banner` added above the login form | `components/auth/Auth.vue`, `types.d.ts` |
| i18n | `vue-i18n`, per-locale catalogs, browser locale middleware, locale on `<html>` and `window.KOEL` | `i18n.ts`, `locales/`, `SetLocaleFromBrowser.php`, `bootstrap/app.php`, `base.blade.php` |
| ACL | Roles `ADMIN`/`MANAGER`/`USER`/`GUEST`, upstream permissions, `USER` management abilities, `users.verified`, `is_public`, policies, resources | `app/Policies/`, `app/Enums/Acl/`, `app/Models/`, `app/Http/Resources/` |
| Critical endpoints | `feature-purity-guard.mjs` proved no module edited a central file; `endpoints-contract.mjs` reads `app/Features/*/guard/endpoints.json`; `routes-baseline-guard.mjs` reads module route files | `scripts/guards/` |
| Assembly (then) | The merge script skipped branches that did not descend from `00`, so v1 and v2 were never merged together | `scripts/merge-zapar-branches.sh`, removed with the two-level model |

The platform also moved the v1 front end onto `vue-i18n` (the shared catalogs in
`js/locales/{en,es}.json`, about 1,000 lines each), which is why its diff touched most components
even though no behavior changed.

## Status at the time

| Workstream | Final | State | Notes |
|---|---|---|---|
| Platform mechanism | `01` | Done | Composition roots, settings registry, i18n core, module-aware guards and their tests |
| ACL | `01` | Done | Roles, permissions, `verified`, `is_public`, policies |
| Auth | `01` | Done | Consolidated `02`+`06`+`07`+`16`+`18`; platform code, not a feature |
| Folded vertical fixes | `01` | Done | `20` sqlite-test, `22` cover-song-image, `23` plus-license-env, `24` misc-fixes |
| Docs | `01` | Done | Documentation is platform-adjacent: `00` owned the files, `01` carried the same content |
| My Songs (pilot) | `07` | Done | Complete module: routes, controllers, repository, screen, composable, tests, feature page |
| Welcome message | `04` | Done | Setting group, API, view composer, banner, settings tab, locales, endpoints |
| Google Docs | `05` | Done | Module, layout, form and its `guard/endpoints.json` |
| Encyclopedia | `02` | Done | Module plus the policy-ability registry seam it needed on the platform |
| Streaming | `03` | Done | Module, stream-host registry, and its `media-src` CSP contribution |
| Branding | `06` | Done | Settings, head composer, shareable pages, favicon storage |
| Seeders | `08` | Done | Module plus the `dev:setup` command |

The `media-src` contribution lives in `03-streaming`, not a fix branch. The suites ran locally for the
first time: the platform passed 2,730 backend tests (1,008 unit, 538 integration,
1,184 feature) and 2,386 frontend tests, and each module passed its own. `mago format`,
`mago lint` and `phpstan` were clean on the platform.

## Auth surface

Auth was the one workstream that edited upstream authentication in place: its flows (a consent screen
inside the Google callback, a restricted anonymous user, consent columns on `users`) could not be a
module that only registers itself. Everything modular went to `app/Features/Auth/`; the rest was a
deliberate platform edit.

That shape put the consent endpoints, the `legal` setting group and the anonymous/SSO services under
`app/Features/Auth/`, while `User`, the Google callback, the invitation flow and the SSO avatar
handling stayed upstream edits. The final stack moved part of that surface: the consent row model is
`ConsentAcceptance` (`app/Features/Auth/Models/ConsentAcceptance.php`), the legal URL rule is
`LegalUrl`, and the surviving API routes are in `app/Features/Auth/routes/api.php`. The pages
`01b-consent.md`, `01c-anonymous.md` and `01d-google-sso.md` own the final contract.

## The swap

The swap was one operation, after every shipping workstream had landed. `release` (`4fc289cdd`) and
`main` (`f0d5bc79d`) stayed untouched while the refactor ran and kept deployable v1.

It ran on 2026-11-25. `release` was assembled from `main` (`f0d5bc79d`), `00` and `01..08`, and the
result was tagged `zapar-v1-2026-11-25`. `scripts/assemble-release.sh` and
`scripts/merge-zapar-branches.sh` drove the assembly; both were removed with the two-level model.

The v1 branches were deleted when the swap landed, and their tags were deleted with the v1 and v2
series: both implementations were discarded as superseded and no recovery path exists. This page is
their record.

The merge reset to `main`, merged `feat/zapar-00-scaffolding` by hand, and ran the merge script:
`feat/zapar-01-platform`, then `02..08` in order. `ZAPAR_BASE` overrode the base ref.

## Known gaps at the time

| # | Item | State |
|---|---|---|
| 2 | **PHP module tests.** Frontend tests are colocated in `js/features/<slug>/`; backend tests are not, because `tests/` is platform-owned. | My Songs, Google Docs, Encyclopedia and Auth use `tests/Feature/<Module>/`. Moving them to `app/Features/<Module>/tests/` needs a phpunit testsuite entry, i.e. a platform change. Open. |
| 3 | **No dependencies in CI-less checkouts.** PHP tests, the frontend suite, `typecheck` and `vp check` need `vendor/` and `node_modules/`. | Closed for this refactor: dependencies were installed and every suite ran locally. A fresh checkout still needs `composer install` and `pnpm install`. |
| 4 | **The purity guard was not in the CI workflow.** It ran only from `guard:all`. | Closed: `.github/workflows/regression-guardrails.yml:34-35` runs `pnpm run guard:purity`, and `deploy-tag.yml` calls that workflow. |
| 5 | **The migration guard did not see module migrations.** It scanned `database/migrations/` only. | Closed: `scripts/guards/migration-risk-guard.mjs:24` matches `app/Features/<Module>/database/migrations/` as well. |
| 6 | **Critical endpoints are only partly owned.** The baseline `scripts/guards/baselines/critical-endpoints.json` is empty. | Closed for the shipped modules: every module with routes declares them. |
| 7 | **i18n is `en` and `es` only.** `i18n.ts` merges those two by name. | Open; a third locale is a platform change. |
| 9 | **Feature branches drift behind the platform.** | Closed at the time: every module was rebased on the platform tip and the purity guard reported it clean. |
| 11 | **The zero-merge rule is a review rule, not a guard.** | Closed: the purity guard failed a `feat/NN-*` branch whose merge-base range contained a merge commit. |

The purity guard still exists, but it is a v2 artifact. Under the linear stack, purity means each
layer's delta is declared and reviewed (`<anchor>~1..<anchor>`), not that a commit avoids central
files.

## Verification at the time

The assembled `release` (tagged `zapar-v1-2026-11-25`, since deleted) was the tree under test:

- Backend: 2,860 tests green — 1,047 unit, 538 integration, 1,275 feature — on in-memory SQLite, platform and seven modules together.
- Frontend: 2,430 tests across 427 files, `vp check` clean over 1,083 files, `vue-tsc` clean and `vp build` producing a production bundle.
- Static analysis: `mago format --check`, `mago lint` and `phpstan` reported nothing on the assembled tree.
- Guards: `feature-purity`, `endpoints-contract`, `routes-baseline`, `migration-risk` and the guard suite (`node --test scripts/guards/*.test.mjs`, 29 tests).

Still unverified:

- The browser: no v2 page was rendered in a real browser; the checks are suites and a build.
- Cross-database: the suite ran on SQLite only; MariaDB and PostgreSQL went to CI.
- CI: `origin` did not resolve during the refactor, so nothing was pushed and no workflow was exercised.

ADR 13 replaced this page's procedure: `main` is a linear 19-layer stack, layers are rewritten in
place, and upstream is a `git rebase --update-refs`, not a merge.
