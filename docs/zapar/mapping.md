---
description: Ownership map of the 19-layer stack - which module and files each layer owns, where the centrals live and how upstream conflicts are resolved.
---

# Ownership map

The fork's base is `upstream/master`; the stack is in [`workflow.md`](workflow.md), modules in
[`feature-modules.md`](feature-modules.md) and the refactor in [`v2-refactor.md`](v2-refactor.md).

## 1. Generations

| Generation | What it is | State |
|---|---|---|
| v1 | Discarded branch series | Superseded. Its code moved to the platform or to the owning module; no recovery path. |
| v2 | Discarded two-level refactor | Superseded. Its content lives in the stack; no recovery path. |
| Current stack | `base/zapar` + 18 layers, with `main` at the tip | Live. |

A v1 branch was not a source of truth: its code moved to the platform or to the owning module, whose
layer page describes it.

The archive is a single flat namespace, `archive/<slug>`. Its tags are pre-v10 history, not part of
the stack.

## 2. v1 provenance (historical)

| v1 | What it was | Current layer |
|---|---|---|
| `01` acl-ispublic | ACL aligned with upstream, `is_public` | `feat/acl` |
| `02` anonymous-role | Anonymous listener on public content | `feat/anonymous-sessions` |
| `03` album-song-public | Public visibility per album and song | `feat/acl` |
| `04` podcast-ownership | Podcast ownership and visibility | `feat/acl` |
| `05` radio-publish-visibility | Radio publishing and visibility | `feat/acl` |
| `06` content-legal-page | Legal pages and consent at sign-up | `feat/consent` |
| `07` google-sso-mobile | Google SSO, mobile flow included | `feat/google-sso` |
| `08` custom-encyclopedia | Encyclopedia per artist and album | `feat/encyclopedia` |
| `09` direct-radio-streaming | Direct radio with `stream_host` | `feat/streaming` |
| `10` i18n | i18n and Spanish translation | `base/zapar` |
| `13` highlight-color | Configurable accent color | `feat/branding` |
| `14` welcome-message | Welcome message with variables | `feat/welcome-message` |
| `15` google-doc-page-mgmt | Published pages from Google Docs | `feat/embedded-pages` |
| `16` google-domain-restriction | SSO without requiring a Workspace domain | `feat/google-sso` |
| `17` seeder-devsettings | Development settings seeder | `feat/demo-seeders` |
| `18` fix-google-no-avatar | Google avatar without losing the uploaded one | `feat/google-sso` |
| `19` branding-favicon | Branding and dynamic favicon | `feat/branding` |
| `20` sqlite-test | Test suite on SQLite | `base/zapar` |
| `21` shareable | Share links and preview cards | `feat/share-metadata` |
| `22` cover-song-image | Cover from the song image | No layer of its own |
| `23` plus-license-env | `FORCE_PLUS_LICENSE` for the Plus gates | `feat/forced-plus` |
| `24` misc-fixes | Loose security fixes | No layer of its own |
| `25` my-songs | The My Songs screen | `feat/my-songs` |

v1 `11` (Docker, Vite, Makefile) and `12` (agents, CI) are in `base/zapar`.

ACL is not a module: every layer reads it, and it writes class-name-resolved files (policies, `User`,
middleware, types). It lives in `app/Policies/`, `app/Enums/Acl/` and `app/Models/User.php`, across
`base/zapar` and `feat/acl`; `Auth` completes in layers 2 to 4, and `20` stays as test infra.

## 3. The 19 layers and their modules

| # | Anchor | Backend module | Frontend module | Tests (main) | Page |
|---|---|---|---|---|---|
| 0 | `base/zapar` | `app/Features/Support/` | platform | `tests/` | `00-scaffolding.md`, `01-platform.md` |
| 1 | `feat/acl` | — (capability) | — | `tests/Feature/User*`, `tests/Unit/Policies/` | `01a-acl.md` |
| 2 | `feat/consent` | `Auth` (shared) | `consent` | `tests/Feature/{Auth,Consent}/` | `01b-consent.md` |
| 3 | `feat/anonymous-sessions` | `Auth` (shared) | `anonymous` | `tests/Feature/Auth/` | `01c-anonymous.md` |
| 4 | `feat/google-sso` | `Auth` (shared) | — | `tests/Feature/KoelPlus/` | `01d-google-sso.md` |
| 5 | `feat/forced-plus` | — (capability) | — | `tests/Feature/ForcedPlusLicenseTest.php` | `01e-forced-plus.md` |
| 6 | `feat/verified-publishing` | — (capability) | — | `tests/Feature/SongVisibilityTest.php` | `01f-verified-publishing.md` |
| 7 | `feat/encyclopedia` | `Encyclopedia` | `encyclopedia` | `tests/Feature/Encyclopedia/` | `02-encyclopedia.md` |
| 8 | `feat/streaming` | — (capability) | `streaming` | `tests/Feature/Radio/` | `03-streaming.md` |
| 9 | `feat/welcome-message` | `WelcomeMessage` | `welcome-message` | `tests/Feature/WelcomeMessage/` | `04-welcome-message.md` |
| 10 | `feat/embedded-pages` | `EmbeddedPages` | `embedded-pages` | `tests/Feature/EmbeddedPages/` | `05-embedded-pages.md` |
| 11 | `feat/branding` | `Branding` | `branding` | `tests/Feature/Branding/` | `06-branding.md` |
| 12 | `feat/my-songs` | `MySongs` | `my-songs` | `tests/Feature/MySongs/` | `07-my-songs.md` |
| 13 | `feat/demo-seeders` | `Seeders` | — | `tests/Feature/Seeders/` | `08-seeders.md` |
| 14 | `feat/promo-banners` | `PromoBanners` | `promo-banners` | `tests/Feature/PromoBanners/` | `09-promo-banners.md` |
| 15 | `feat/remove-plus` | `RemovePlus` | `remove-plus` | `tests/Feature/RemovePlus/` | `10-remove-plus.md` |
| 16 | `feat/share-metadata` | `ShareMetadata` | `share-metadata` | `tests/Feature/{ShareMetadata,Seo}/` | `11-share-metadata.md` |
| 17 | `feat/login-cover` | — (frontend) | `login-cover` | `components/auth/*.spec.ts` | `12-login-cover.md` |
| 18 | `feat/google-mobile-sso` | `Auth` (shared) | — | `tests/Feature/GoogleMobileSsoTest.php` | `13-google-mobile-sso.md` |

```text
base/zapar                    platform, Support, docs, guards, CI
+-- feat/acl                  policies, User, invitations
+-- feat/consent              Auth provider, consent, Upgrade
+-- feat/anonymous-sessions   Auth, builders, shell menus
+-- feat/google-sso           SSO controllers and services
+-- feat/forced-plus          License services, AppServiceProvider
+-- feat/verified-publishing  ScanCommand, publishing listeners
+-- feat/encyclopedia         Encyclopedia
+-- feat/streaming            Radio, UrlOrigin, playback services
+-- feat/welcome-message      WelcomeMessage
+-- feat/embedded-pages       EmbeddedPages
+-- feat/branding             Branding, PWA manifest, theme
+-- feat/my-songs             MySongs
+-- feat/demo-seeders         Seeders
+-- feat/promo-banners        PromoBanners
+-- feat/remove-plus          RemovePlus
+-- feat/share-metadata       ShareMetadata, Seo, builders
+-- feat/login-cover          auth components, anonymous feature
+-- feat/google-mobile-sso    mobile ID token verification, consent
```

The tests column names the main directory; the layer diff lists the rest.

`Auth` is the most shared module: `feat/consent` creates its provider and consent,
`feat/anonymous-sessions` the anonymous session, `feat/google-sso` the SSO flow; `feat/acl` touches
`app/Features/Auth/Services/AnonymousSessionService.php`. The base stubs `EmbeddedPages` and
`ShareMetadata` for their layers.

Pages `01a`-`01f` and `02`-`13` live in `docs/zapar/features/`. Layer 0 carries **all** of
`docs/zapar/`, operational documents and pages `00` and `01`; later layers add only their page.

## 4. Platform files per layer

| # | Anchor | Files it owns |
|---|---|---|
| 0 | `base/zapar` | The rest of the platform: contracts and registries, settings, i18n, guards, environment, `routes/*.base.php`, `config/`, `scripts/guards/`, `.github/workflows/`, `bootstrap/providers.php`. |
| 1 | `feat/acl` | `app/Http/Requests/API/{InviteUser,RevokeUserInvitation,UserStore,UserUpdate}Request.php`, `app/Repositories/UserRepository.php`, `app/Services/UserInvitationService.php`, `app/Services/UserProspectGuard.php`, `database/migrations/`. |
| 2 | `feat/consent` | `app/Services/Upgrade/`, `app/Console/Commands/UpgradeDataCommand.php`, `app/Services/UserInvitationService.php`, `database/migrations/`. |
| 3 | `feat/anonymous-sessions` | `app/Builders/UserBuilder.php`, `routes/console.php`, context menus and shell controls. |
| 4 | `feat/google-sso` | `app/Http/Controllers/SSO/`, `app/Services/Auth/`, `app/Values/User/SsoUser.php`, `resources/views/sso-consent.blade.php`. |
| 5 | `feat/forced-plus` | `app/Services/License/`, `app/Providers/AppServiceProvider.php`. |
| 6 | `feat/verified-publishing` | `app/Console/Commands/ScanCommand.php`, `app/Listeners/MakePlaylistSongsPublic.php`, preference, radio and user forms. |
| 8 | `feat/streaming` | `app/Services/Radio/`, `app/Services/Network/UrlOrigin.php`, `app/Http/Controllers/API/{FetchRadioStationStreamUrl,RadioStationNowPlaying}Controller.php`, `app/Http/Controllers/StreamRadioController.php`, `app/Providers/{Radio,Podcast}DirectPlaybackServiceProvider.php`, `config/csp.php`, `resources/assets/js/services/{QueuePlaybackService,RadioPlaybackService}.ts`. |
| 11 | `feat/branding` | `app/Services/PwaManifestService.php`, `app/Values/Branding.php`, `resources/assets/js/composables/useBranding.ts`, `resources/assets/js/utils/color.ts`, `resources/assets/js/stores/themeStore.ts`. |
| 16 | `feat/share-metadata` | `app/Seo/`, `app/Builders/`, `app/Models/{Album,Artist}.php`, `app/Repositories/{Album,Artist,Song}Repository.php`, `app/Hooks/Filter.php`. |
| 17 | `feat/login-cover` | `resources/assets/js/components/auth/`, `resources/assets/js/features/anonymous/`. |
| 18 | `feat/google-mobile-sso` | `app/Features/Auth/` (controllers, requests, services, exceptions and mobile lang), `app/Values/User/SsoUser.php`, `config/services.php`, `app/Helpers.php`, `.env.example`, `docs/environment-variables.md`. |

## 5. Central files

`CENTRAL_FILES` and `CENTRAL_PREFIXES` in `scripts/guards/feature-purity-guard.mjs` are the source of
truth; this table is the map.

| Area | Files |
|---|---|
| Dependencies | `composer.json`, `composer.lock`, `package.json`, `pnpm-lock.yaml` |
| Bootstrap | `bootstrap/app.php`, `bootstrap/providers.php`, `app/Providers/` |
| Routes | `routes/api.base.php`, `routes/web.base.php` |
| Shared backend | `app/Helpers.php`, `app/Models/User.php`, `app/Services/SettingService.php`, `app/Http/Controllers/API/FetchInitialDataController.php`, `app/Policies/`, `app/Http/Middleware/` |
| Frontend composition roots | `resources/assets/js/app.ts`, `App.vue`, `registerHooks.ts`, `router.ts`, `hooks.ts`, `config/routes.ts`, `config/hooks.ts`, `types.d.ts`, `composables/usePolicies.ts`, `stores/settingStore.ts`, `components/layout/main-wrapper/MainContent.vue`, `components/screens/SettingsScreen.vue` |
| Views and configuration | `resources/views/base.blade.php`, `resources/views/index.blade.php`, `config/koel.php`, `config/services.php`, `.env.example`, `docs/environment-variables.md` |
| Translations | `resources/lang/` |
| Tests | `tests/TestCase.php`, `tests/Helpers.php` |

1. **It is a composition root.** `router.ts`, `MainContent.vue`, `SettingsScreen.vue`, `App.vue` and
   `app.ts` apply the filters; editing them edits the mechanism the module plugs into.
2. **It is a shared contract.** `types.d.ts`, `SettingService` and `User` are read by every layer.
3. **It is upstream's.** `config/koel.php`, `bootstrap/app.php`, `composer.json` and the lockfiles
   change on every sync; a fork edit there is a permanent rebase cost.

A central is not untouchable: the stack is cumulative and a layer may need one if its page declares
it ([`feature-modules.md`](feature-modules.md) §7). `conflictSurface` in [`layers.json`](layers.json)
is the source of truth for rebase cost; [`layers.upstream.json`](layers.upstream.json) holds declared
dependencies. `central` there also counts tests, docs, migrations and top-level routes, not just
product files.

## 6. Where upstream conflicts fall

| File or area | Owning layer | Where it is resolved |
|---|---|---|
| `config/koel.php`, `bootstrap/app.php`, `bootstrap/providers.php` | `base/zapar`; consent and anonymous-sessions edit `bootstrap/app.php`, consent and forced-plus edit `config/koel.php`, streaming and share-metadata edit `bootstrap/providers.php` | In the layer that owns the line that collides. |
| `config/services.php`, `composer.*`, `package.json`, `pnpm-lock.yaml` | `base/zapar` | In layer 0. |
| `resources/views/{base,index}.blade.php`, `resources/lang/`, `types.d.ts`, `router.ts`, `app.ts`, `hooks.ts`, `config/*`, `routes/web.base.php` | `base/zapar`; acl, consent and google-sso edit catalogs, types or routes | In the layer that owns the line that collides. |
| `app/Helpers.php` | `base/zapar`; google-sso, branding and share-metadata add helpers | In the layer that owns the line that collides. |
| `app/Models/User.php` | `base/zapar` rewrites it; `feat/acl`, `feat/anonymous-sessions`, `feat/google-sso` and `feat/verified-publishing` edit it | In the layer that owns the line that collides. |
| `app/Policies/` | `base/zapar` rewrites them; `feat/acl` and `feat/verified-publishing` edit their own | In the layer that owns the policy. |
| `app/Http/Middleware/`, `app/Services/SettingService.php` | `base/zapar` | In layer 0. |
| `app/Features/Auth/` | `feat/acl` (one service), `feat/consent` (provider and consent), `feat/anonymous-sessions`, `feat/google-sso` | In the layer that introduced the file. |
| Routes, migrations, views, translations and screens of a module | The module's layer | In that layer. |

The upstream sync rebases the whole stack, never merges into `main`. Each conflict is resolved once,
in the layer being replayed; later layers inherit it. See [`upstream-sync.md`](upstream-sync.md).
