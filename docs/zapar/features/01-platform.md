---
description: The platform half of layer 0 - module discovery, the ability, resource-field and settings registries, i18n, CSP, SEO, shell hooks and branding.
---

# 01 — Platform

- **Layer:** `base/zapar` — commit 0 of 18 over `upstream/master`.
- **Depends on:** `upstream/master`.
- **Precedes:** `feat/acl` (layer 1) and every module that uses these seams.
- **Status:** delivered.

Layer 0 is a **snapshot**, not a runnable base: `withMiddleware()` returns with
`feat/anonymous-sessions` (layer 3), the `LicenseServiceInterface` binding with `feat/forced-plus`
(layer 5), `koel_readable_text_color()` with `feat/branding` (layer 11), `seo_title()`/`seo_head()`
with `feat/share-metadata` (layer 16). Only the tip is a complete tree. Environment and CI are in
[`00 — Scaffolding`](00-scaffolding.md).

## What it does

Layer 0 (`base/zapar`) installs the contracts every layer uses to register without editing the shell:
module discovery, abilities, resource fields, settings, i18n, CSP, SEO, hooks and branding. It adds no
product capability and registers no setting group; its delta is 641 files, 536 modified and 105 new,
touching `app/Models/User.php`, five policies, the base routes, the catalogs and `AppServiceProvider`.
[`layers.json`](../layers.json) records the surface per layer, with paths, lines and `conflictSurface`.

## How it works

### Discovery

| Side | Mechanism | File |
|---|---|---|
| Backend | `glob(app/Features/*/FeatureServiceProvider.php)`, abstract classes filtered with `ReflectionClass::isAbstract()`, and the resulting list appended to the providers | `bootstrap/providers.php` |
| Backend | `boot()` is `final`: loads migrations, views (`<slug>::`), translations (`<slug>::`), `api`/`web` routes, abilities, setting groups and CSP; then calls `bootFeature()` | `app/Features/Support/FeatureServiceProvider.php` |
| Frontend | `import.meta.glob('@/features/*/register.ts', { eager: true })`, keys ordered, `register()` once per module | `resources/assets/js/registerHooks.ts` |
| Frontend | `registerHooks()` runs before `createApp()` and before the `Router` is built | `resources/assets/js/app.ts:18` |

In layer 0 no concrete provider exists: the glob finds only `Support` and discards it. `slug()` comes
from the kebab-case directory (`MySongs` → `my-songs`); a module overrides `bootFeature()` or
`settingGroups()`, never `boot()`. On the frontend, `FeatureModule` in
`resources/assets/js/features/contract.ts` exports `register()`; a module never edits `registerHooks.ts`,
`router.ts`, `MainContent.vue` or `SettingsScreen.vue`.

```text
bootstrap/providers.php
   |  glob app/Features/*/FeatureServiceProvider.php
   |  ReflectionClass::isAbstract() -> Support discarded
   v
FeatureServiceProvider::boot()        (final)
   |  migrations, views, lang, api/web routes
   |  abilities, setting groups, CSP directives
   v
bootFeature()   /   settingGroups()   <- module override
```

### Where a module lives

| Piece | Path |
|---|---|
| Backend | `app/Features/<Module>/`: provider, `routes/{api,web}.php`, `database/migrations/`, `resources/views/`, `resources/lang/`, `Settings/`. |
| Frontend | `resources/assets/js/features/<slug>/`: `register.ts`, components and `locales/{en,es}.json`. |
| Tests | `tests/Feature/<Module>/` and `tests/Unit/<Module>/`. |
| Critical endpoints | `app/Features/<Module>/guard/endpoints.json`. |
| Page | `docs/zapar/features/<prefix>-<slug>.md`. |

### Registries

| Registry | API | Semantics |
|---|---|---|
| `AbilityRegistry` | `register(string, callable)`, `install()`, `resolve()` | Installed behind `Gate::before`; `true` grants, `false` denies and `null` defers to the policy. An unknown ability also defers. |
| `ResourceFieldRegistry` | `register(resourceClass, field, resolver, inEmbeds = false)`, `resolve()` | The resource opts in with `featureFields()`; fields stay out of embeds unless the registration asks for them. |
| `UiFlagRegistry` | `register(UiSurface, bool)`, `isVisible()`, `all()` | Every surface is visible by default; a module declares only what it hides. |
| `SettingGroupRegistry` | `add()`, `get()`, `all()` | `get()` throws `SettingGroupNotFoundException` when the key is not registered. |
| `CspDirectiveRegistry` | `register(module, directive, sources)`, `directives()`, `toHeader(nonce)` | Plain sources or lazy closures; the header is built once per HTML response. |
| `SeoMetadataRegistry` | `register(resolver, priority = 0)`, `resolveFor(Request)` | Sorts by descending priority and returns the first non-null `SeoMetadata`. |

### CSP

`app/Features/Support/Csp/CspDirectiveRegistry.php` holds the baseline: `default-src 'self'`,
`script-src 'self'`, `style-src 'self' 'unsafe-inline'`, `img-src 'self' data:`,
`font-src 'self' data:`, `connect-src 'self'`, `object-src 'none'`, `base-uri 'self'` and
`form-action 'self'`.
`app/Http/Middleware/ContentSecurityPolicy.php` sends it only with `CSP_ENABLED=true`, generates a
32-character nonce, shares it as `$cspNonce` and stamps it into inline scripts in `base.blade.php`,
`index.blade.php` and `sso-callback.blade.php`. `CSP_REPORT_ONLY` defaults to `true`; `frame-ancestors`
comes per request from `CSP_FRAME_ANCESTORS`, and for `embed`/`embeds` routes from
`CSP_EMBED_FRAME_ANCESTORS`.

Only `EmbeddedPages` (`frame-src` with published page origins) and `ShareMetadata` (`img-src` with the
app, image storage and the CDN) override `cspDirectives()`; `Branding` adds none. Radio and podcasts
add `media-src` from `app/Providers/RadioDirectPlaybackServiceProvider.php` and
`app/Providers/PodcastDirectPlaybackServiceProvider.php`, with lazy sources tied to the request user,
bypassing the provider hook.

### SEO and branding

`SeoMetadata` (`app/Values/Seo/SeoMetadata.php`) is a read-only value object with title, description,
canonicalPath, imageUrl, imageAlt, type, siteName, twitterCard, indexable and locale, built with
`make()`. `ResolvesSeoMetadata::resolve(Request): ?SeoMetadata` is the contract and
`SeoMetadataRegistry` the composition point; the provider and the resolvers arrive with
`feat/share-metadata` (layer 16).

`Branding` (`app/Values/Branding.php`) normalizes name, logo, cover, favicon, description, shareImage
and accentColor; `HexColor::normalize()` accepts `#rgb` and `#rrggbb` and drops the rest. `koel_branding()`
reads the setting and `base.blade.php` uses it for the favicon, the accent color and
`window.KOEL.branding`. The settings module, the screen and the accent text color — used only when a
color is configured — arrive with `feat/branding` (layer 11).

## Settings

`App\Settings\Contracts\SettingGroup` has four methods: `key()`, `rules()`, `read()` and `write()`.
`SettingService::settingGroup($key)` resolves the group; `updateSettingGroup($key, $payload)` validates
against `rules()`, delegates to `write()` and returns `read()`. No central endpoint lists the groups:
each module publishes its own `GET`/`PUT`.

Layer 0 registers none. Its `app/Features/EmbeddedPages/Settings/EmbeddedPagesSettingGroup.php` stub
defines `rules()` alone — `key()`, `read()` and `write()` missing — with no registrar; the full group
arrives with `feat/embedded-pages` (layer 10).

## Permissions

Layer 0 brings only the registry and the `Gate::before` contract; `feat/acl` (layer 1) completes the
matrix.

| Role | `MANAGE_SETTINGS` | `MANAGE_USERS` | `MANAGE_SONGS` | `MANAGE_RADIO_STATIONS` | `MANAGE_PODCASTS` | `verified` flag |
|---|---|---|---|---|---|---|
| `ADMIN` | yes | yes | yes | yes | yes | yes |
| `MANAGER` | no | yes | yes | yes | yes | no |
| `USER` | no | yes | yes | yes | yes | no |
| `GUEST` | no | no | no | no | no | no |

Total: 5 / 4 / 4 / 0. `Role::default()` is `USER`, `MANAGER` stays for Plus installations, and no
`MODERATOR` exists.

`verified` is a boolean flag, `false` by default, orthogonal to roles and abilities; only an Admin
writes it (`UserPolicy::verify`, `app/Policies/UserPolicy.php:44`). `SongPolicy::changeVisibility`
(`app/Policies/SongPolicy.php:32`) requires `verified && (MANAGE_SONGS || own)`;
`RadioStationPolicy::publish` (`app/Policies/RadioStationPolicy.php:46`) requires `verified`. An upload
is born public only when `shouldPublishUploads()` is true (`app/Models/User.php:151`), that is
`verified` plus `make_uploads_public`. Podcasts and episodes are public by design: their RSS needs
public audio; Plus plays no part. See
[`01f — Verified publishing`](01f-verified-publishing.md).

## UI surface

| Seam | File | What it exposes |
|---|---|---|
| Blade stacks | `resources/views/base.blade.php` | `@stack('head')` and `@stack('scripts')`. |
| Layouts | `resources/assets/js/App.vue:128` | `Filter.LAYOUTS` replaces the active layout (`default`/`auth`) with the one a module registers. |
| Hook slots | `resources/assets/js/config/hooks.ts`, `types.d.ts` | Twelve slots: `app.top`, `sidebar.footer`, `screen.header`, `accept-invitation-form.footer`, `about.version.footer`, `footer.bar`, `login.banner`, `login.side`, `login-form.footer`, `profile-tab.footer`, `resource.context-menu`, `resource.detail.actions`. |
| Commercial surfaces | `config/uiSurfaces.ts`, `UiFlagRegistry`, `useUiSurfaces` | Six surfaces (`plus_upgrade`, `plus_edition`, `plus_attribution`, `plus_support`, `plus_sponsorship_bar`, `plus_release_notice`), visible by default. |
| Regions | `useUiRegions` | `footer_bar`: `claim()`/`release()` with a claim count to coordinate the bar. |
| Client policies | `usePolicies`, `Filter.POLICIES` | Predicates such as `canPublishSong`, `editSong`, `manageUsers`, `manageSettings`. |
| Branding | `useBranding` | Logo, cover, favicon, share image, description and accent fallbacks from `window.KOEL.branding`. |
| Bootstrap | `resources/views/base.blade.php` | `window.KOEL`: `base_url`, `locale`, `branding`, demo/anonymous flags, Pusher/Reverb. |
| Backend hooks | `app/Hooks/HookRegistry.php` | `add_filter`/`apply_filters` and `add_action`/`do_action`; the names live in `app/Hooks/Filter.php` and `Action.php`. |

## i18n

`resources/assets/js/i18n.ts` installs `vue-i18n` with the shared catalogs
`resources/assets/js/locales/{en,es}.json` and deep-merges each `features/<slug>/locales/{en,es}.json`;
`fallbackLocale` is `en` and `locale` comes from `window.KOEL.locale`.

`App\Http\Middleware\SetLocaleFromBrowser` parses `Accept-Language`, sorts by `q`, normalizes the
region (`es-AR` → `es`) and accepts only `en` and `es`; no match keeps the default. The backend writes
`<html lang>` and `window.KOEL.locale` in `base.blade.php`.

## Tests

| Test | Cases |
|---|---|
| `tests/Unit/Features/Support/FeatureServiceProviderTest.php` | 1 |
| `tests/Unit/Features/Support/AbilityRegistryTest.php` | 4 |
| `tests/Unit/Features/Support/ResourceFieldRegistryTest.php` | 3 |
| `tests/Unit/Features/Support/UiFlagRegistryTest.php` | 3 |
| `tests/Unit/Features/Support/Csp/CspDirectiveRegistryTest.php` | 6 |
| `tests/Unit/Settings/SettingGroupRegistryTest.php` | 3 |
| `tests/Feature/Http/Middleware/SetLocaleFromBrowserTest.php` | 2 |
| `tests/Feature/Support/ContentSecurityPolicyTest.php` | 8 |
| `tests/Feature/Support/ViewNamespaceTest.php` | 1 |

| Spec | Cases |
|---|---|
| `resources/assets/js/composables/useBranding.spec.ts` | 8 |
| `resources/assets/js/composables/usePolicies.spec.ts` | 20 |
| `resources/assets/js/composables/useUiRegions.spec.ts` | 4 |
| `resources/assets/js/composables/useUiSurfaces.spec.ts` | 3 |
| `resources/assets/js/utils/deepMerge.spec.ts` | 4 |
| `resources/assets/js/utils/color.spec.ts` | 4 |

## Known limits

- **Discovery discovers nothing here.** There is no concrete provider to find.
- **No setting group is registered.** The Embedded Pages stub cannot be instantiated until
  `feat/embedded-pages` (layer 10) completes it.
- **i18n is `en` and `es`.** A third locale is a platform change, not one more catalog.
- **CSP is opt-in.** The baseline has no `media-src` or `frame-src`; streaming, embedded pages and
  share metadata add them.
- **The purity guard no longer measures this stack.** With `~1`, 10 of the 18 anchors touch central
  files.
- **Module PHP tests live in `tests/Feature/<Module>/`.** Moving them into the module needs a PHPUnit
  testsuite entry, which is a platform change.
