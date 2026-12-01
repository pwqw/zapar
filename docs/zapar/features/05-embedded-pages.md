---
description: External documents published as public pages, one per slug, rendered outside the shell in a sandboxed iframe whose frame-src policy lists their exact origins.
---

# 05 — Embedded pages

- **Layer:** `feat/embedded-pages` — commit 10 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (`SettingGroup` registry, module i18n, `CspDirectiveRegistry`) and the
  `base/zapar` SPA fallback.
- **Status:** delivered.

## What it does

The operator publishes external documents, Google Docs or any embeddable URL, as public pages, one per
slug. Each renders outside the shell: an iframe and a link to open it in another tab. `frame-src` lists
the exact origins of the saved `embed_url` values.

## How it works

1. **Embedded Pages** under Settings > Server, with `manageSettings`. **Add Page** opens a native dialog
   with title, slug, embed URL and back URL; **Save** replaces the whole list at once.
2. A visitor opens `/document/<slug>` with clean URLs, or `/#/document/<slug>` without them: `h1`,
   iframe and **Open in new tab**.
3. **Back** follows history, then `back_url`, then `/home`.

```text
visitor  /document/<slug>    (or / without clean URLs)
   |
   v
DocumentScreen.vue --GET--> api/embedded-pages/<slug>  -> page, or 404
   |
   v
h1 + iframe(embed_url) + Open in new tab    Back: history > back_url
```

| State | What the visitor sees |
|---|---|
| `loading` | Indicator with `aria-live="polite"` and an overlay on the iframe |
| `ready` | `h1`, titled iframe and the link to a new tab |
| `notFound` | "Page not found", **Back**, no link |
| `missingUrl` | "The embed URL is not available.", **Back** and, with `back_url`, the link and the visible URL |
| `error` | "Could not load the document.", **Retry** and **Open in new tab** |

The iframe counts as loaded on `load`; an 8-second timeout or `error` shows `error`.

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/embedded-pages/{slug}` | Returns the published page or `404` | Public |
| `GET` | `api/settings/embedded-pages` | Returns the whole list | `auth` + `MANAGE_SETTINGS` |
| `PUT` | `api/settings/embedded-pages` | Replaces the list and returns the read-back | `auth` + `MANAGE_SETTINGS` |

Both settings endpoints return the bare list, not a `{pages: …}` envelope: the controllers unwrap
`->read()['pages']` and `$settings['pages']`
(`app/Features/EmbeddedPages/Http/Controllers/ShowEmbeddedPagesSettingsController.php:25`,
`app/Features/EmbeddedPages/Http/Controllers/UpdateEmbeddedPagesSettingsController.php:28`). The `PUT`
takes `{pages: [...]}` and answers `[...]`.

An unknown slug 404s from the API only: with clean URLs the HTML route answers `200` through the SPA
fallback; without them the page lives in the hash.

## Settings

| Group | Key | Type | Default | Where it is read |
|---|---|---|---|---|
| `embedded-pages` | `embedded_pages` | List of `{title, slug, embed_url, back_url}` | `[]` | `ShowEmbeddedPageController`, `EmbeddedPagesSettingGroup` and `EmbeddedPagesCsp` |

`write()` stores `null` when empty; `read()` normalizes to `{pages: []}`. One setting per installation.

## Permissions

| Rule | Where | Effect |
|---|---|---|
| Settings tab | `resources/assets/js/features/embedded-pages/register.ts:17` | Only with `currentUserCan.manageSettings()` |
| Settings read | `app/Features/EmbeddedPages/Http/Controllers/ShowEmbeddedPagesSettingsController.php:23` | `403` without `MANAGE_SETTINGS` |
| Settings write | `app/Features/EmbeddedPages/Http/Controllers/UpdateEmbeddedPagesSettingsController.php:24` | `403` without `MANAGE_SETTINGS` |
| Public page | `app/Features/EmbeddedPages/routes/api.php:8` | No `auth`; returns the saved page with that slug |

No per-page permission: whoever manages settings publishes, edits and unpublishes them all.

## Data model

| Field | Rule |
|---|---|
| `title` | Required, string, maximum 100 |
| `slug` | Required, maximum 100, `^[a-z0-9]+(?:-[a-z0-9]+)*$`, unique case-insensitively |
| `embed_url` | Nullable, absolute `http` or `https` URL |
| `back_url` | Nullable, absolute `http` or `https` URL |

- `pages` is required and must be an array; the empty list unpublishes every slug.
- Rows without `title` or `slug` are dropped on normalize; no migration, no table.

## UI surface

| Piece | Path | Notes |
|---|---|---|
| Registration | `resources/assets/js/features/embedded-pages/register.ts:16-50` | Tab, route, screen and layout |
| Route | `resources/assets/js/features/embedded-pages/register.ts:34-39` | `document`, `/document/:slug`, `meta: {public: true, layout: 'embedded-page'}` |
| Layout | `resources/assets/js/features/embedded-pages/components/EmbeddedPageLayout.vue` | Wraps the screen without the shell |
| Screen | `resources/assets/js/features/embedded-pages/components/DocumentScreen.vue` | States, iframe, `h1`, `HookSlot resource.detail.actions` |
| Settings | `resources/assets/js/features/embedded-pages/components/EmbeddedPagesSettingGroup.vue` | List, add, edit, remove and save |
| Dialog | `resources/assets/js/features/embedded-pages/components/EmbeddedPageForm.vue` | `<dialog>` with `showModal()`, focus on the title, then back to the trigger |
| CSP | `app/Features/EmbeddedPages/Csp/EmbeddedPagesCsp.php` | `frame-src` with exact origins, deduplicated |

The iframe carries `sandbox="allow-scripts allow-same-origin allow-popups
allow-popups-to-escape-sandbox allow-forms"`, `referrerpolicy="no-referrer-when-downgrade"` and
`allowfullscreen`.

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| `embeddedPages.*` | 31 | `en`/`es` complete | All read from the screen, the form or the tab |
| Reused base | 4 | — | `ui.buttons.add`, `ui.buttons.update`, `ui.buttons.retry`, `notifications.unknownError` |

## Tests

| File | Methods |
|---|---|
| `tests/Feature/EmbeddedPages/EmbeddedPagesTest.php` | 11 |
| `tests/Unit/Features/EmbeddedPages/FeatureServiceProviderTest.php` | 6 |
| `tests/Unit/Features/EmbeddedPages/Settings/EmbeddedPagesSettingGroupTest.php` | 2 |
| **Backend total** | **19** |

| File | Methods |
|---|---|
| `resources/assets/js/features/embedded-pages/components/EmbeddedPagesSettingGroup.spec.ts` | 11 |
| `resources/assets/js/features/embedded-pages/components/DocumentScreen.spec.ts` | 9 |
| `resources/assets/js/features/embedded-pages/register.spec.ts` | 4 |
| `resources/assets/js/features/embedded-pages/locales/locales.spec.ts` | 2 |
| `resources/assets/js/features/embedded-pages/services/embeddedPagesService.spec.ts` | 2 |
| **Frontend total** | **28** |

## Known limits

- **The HTML route does not resolve the slug.** With clean URLs it answers `200` through the SPA
  fallback even for a missing slug; without them it answers `404` and the page lives at
  `/#/document/<slug>`. The `404` is the API's, `notFound` the client's.
- **`frame-src` resolves in `boot()`.** `FeatureServiceProvider::cspDirectives()` reads the setting at
  startup; PHP-FPM rereads it per request, Octane keeps it until a restart.
- **The CSP needs `CSP_ENABLED=true`.** Off by default, the iframe has no origin restriction.
- **No reordering.** Insertion order only.
- **No content of its own.** No import, sync, versioning, comments or read metrics.
- **No per-page permission.** One global list; rows publish and unpublish whole.
- **The sandbox is fixed.** Downloads, top-window links and `target="_top"` forms may fail.
- **A page without `embed_url` stays published.** The screen shows `missingUrl`; remove the row to
  unpublish.
- **A `422` does not reopen the dialog.** The error renders by the row after it closes.
