---
description: The installation identity resolved into window.KOEL.branding, with per-field image fallbacks, accent validation, and how an absent image is preserved while an explicit null resets it.
---

# 06 — Branding

- **Layer:** `feat/branding` — commit 11 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (settings registry, filters, i18n) and the base branding seam
  (`App\Values\Branding`, `koel_branding()`, manifest).
- **Precedes:** `feat/share-metadata` (16) reads the share image and resolved identity; `feat/login-cover`
  (17) reads the name and description.
- **Status:** delivered.

## What it does

The identity is a name, description, logo, cover, favicon, share image and accent color, resolved into
`window.KOEL.branding` and read by the tab, login, sidebar, manifest and header. Without an accent,
Koel's orange and `theme-color` stay at `#111111`.

## How it works

1. **Branding** (`id: identity`) under Settings > Server, with `manageSettings`.
2. Each image has a preview, **Change** and **Reset**; the accent is a color field with help.
3. **Save** validates, stores, shows a toast, then asks to reload.
4. **Reset** sends `null` (or an empty string): the setting loses that image and the fallback returns.
5. The accent applies at startup from `window.KOEL.branding.accent_color`; while present it beats
   `--color-highlight` and Kameleon's cover color.

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/settings/branding-identity` | Returns the resolved identity with its fallbacks | Public |
| `PUT` | `api/settings/branding-identity` | Validates, stores and returns the read-back | `auth` + `MANAGE_SETTINGS` |

Both responses share `name`, `description`, `logo`, `cover`, `favicon`, `favicon_type`, `share_image`,
`accent_color` and `has_custom: {logo, cover, favicon, share_image}`.

## Settings

| Group | Key | Type | Default | Where it is read |
|---|---|---|---|---|
| `branding-identity` | `branding` | Identity object | Empty | `BrandingIdentityService::resolved()` and `SettingService::getBranding(Organization::default())` |

The setting is read and written **always** with `Organization::default()`, never the request's
organization (`app/Features/Branding/Services/BrandingIdentityService.php:46,98,104`).

## Permissions

| Rule | Where | Effect |
|---|---|---|
| Settings tab | `resources/assets/js/features/branding/register.ts:13` | Only with `currentUserCan.manageSettings()` |
| `MANAGE_SETTINGS` on `PUT` | `app/Features/Branding/Http/Controllers/UpdateBrandingIdentityController.php:25` | `403` without the permission |
| `auth` on write | `app/Features/Branding/routes/api.php:9` | `401` without a session |
| Public read | `app/Features/Branding/routes/api.php:7` | The shell and the manifest read it without a session |

## Data model

| Field | Validation | Storage |
|---|---|---|
| `name` | Required, maximum 100 | String |
| `description` | Nullable, maximum 255 | String; when missing, the API returns `app.tagline` |
| `accent_color` | Nullable, `#rgb` or `#rrggbb` | String; an invalid value resolves to `null` |
| `logo` | Data URL PNG/JPEG/WebP/SVG, 5 MB | File on the `images` disk; raster re-encoded to 640 px wide, SVG sanitized and stored unscaled |
| `cover` | Data URL PNG/JPEG/WebP/SVG, 5 MB | File on the `images` disk; raster re-encoded to 640 px wide, SVG sanitized and stored unscaled |
| `favicon` | Data URL ICO/PNG, 512 KB | File stored without re-encoding |
| `share_image` | Data URL PNG/JPEG/WebP, 5 MB | File, maximum width 1200 |

`ValidBrandingImage` and `ValidFaviconImage` check MIME, magic bytes and size, never dimensions; the
hints (512×512, 16–512 px, 1200×630) are copy. The client resends only a new data URL or `null`; a
field left out of the payload keeps its stored image.

| Field | Fallback chain |
|---|---|
| `favicon` | favicon > logo > `img/favicon.ico` |
| `share_image` | share image > logo > `img/icon.png` |
| `description` | stored description > `app.tagline` |
| `logo` / `cover` | `null` without customization; the UI uses `img/logo.svg` and `covers/default.svg` |
| `accent_color` | `null` when absent or not a 3/6-digit hex |

```text
+----------------------------------------------------------------------+
| AN ABSENT IMAGE IS PRESERVED, A NULL RESETS IT                       |
| The client omits unchanged images, so logo, cover, favicon and       |
| share image keep their stored files. A null or an empty string       |
| removes the image and restores its fallback.                         |
+----------------------------------------------------------------------+
```

## UI surface

| Piece | Path | Notes |
|---|---|---|
| Registration | `resources/assets/js/features/branding/register.ts:12-28` | `identity` tab and accent application |
| Settings | `resources/assets/js/features/branding/components/BrandingSettingGroup.vue` | Form, per-field errors and reload dialog |
| Image | `resources/assets/js/features/branding/components/BrandingImageInput.vue` | Preview, change and reset |
| Reload | `resources/assets/js/features/branding/components/ReloadPrompt.vue` | Modal `<dialog>` with **Reload** / **Later** |
| Accent on the client | `resources/assets/js/features/branding/composables/useBrandingAccent.ts` | Reads the payload and calls `themeStore.setBrandAccentColor()` |
| Theme | `resources/assets/js/stores/themeStore.ts:106-126` | Reapplies the accent on theme change and in `setCoverColors()` |
| Contrast | `resources/assets/js/utils/color.ts:112` | `accessibleHighlightColor()` derives an AA variant of the accent |
| Pre-render | `resources/views/base.blade.php:5-9,18-19` | `--color-highlight`, `--color-highlight-fg`, `theme-color` and `msapplication-navbutton-color` |
| Contrast in PHP | `app/Helpers.php:297` | `koel_readable_text_color()` picks the foreground for the fill |
| Manifest | `app/Services/PwaManifestService.php:56-58` | `theme_color` and `background_color` take the accent or `#111111` |

The surfaces test proves with `AuthFormCard`, `SidebarBrand` and `useBranding()` that login paints no
logo, the sidebar uses name and logo, and the custom cover is exposed.

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| `branding.*` | 22 | `en`/`es` complete | All 22 are read; includes the four dimension hints |
| `branding::messages.*` | 3 | `en`/`es` complete | `invalid_image`, `invalid_favicon`, `invalid_color` |

## Tests

| File | Methods |
|---|---|
| `tests/Feature/Branding/BrandingIdentityTest.php` | 11 |
| `tests/Unit/Values/BrandingTest.php` | 7 |
| `tests/Feature/BrandingHeadTest.php` | 6 |
| `tests/Feature/Branding/BrandingSeoResolverTest.php` | 5 |
| `tests/Feature/Branding/BrandingManifestTest.php` | 2 |
| `tests/Feature/Branding/BrandingPayloadTest.php` | 2 |
| **New in layer files** | **33** |
| New in `tests/Feature/PwaManifestTest.php` and `tests/Unit/HelperTest.php` | 6 |
| **New backend total** | **39** |

| File | Methods |
|---|---|
| `resources/assets/js/features/branding/composables/useBrandingAccent.spec.ts` | 6 |
| `resources/assets/js/features/branding/components/BrandingSettingGroup.spec.ts` | 6 |
| `resources/assets/js/features/branding/surfaces.spec.ts` | 5 |
| `resources/assets/js/features/branding/register.spec.ts` | 3 |
| `resources/assets/js/features/branding/locales/locales.spec.ts` | 1 |
| `resources/assets/js/utils/color.spec.ts` (new) | 4 |
| **New frontend total** | **25** |

The existing `resources/assets/js/stores/themeStore.spec.ts` (14 methods) and
`resources/assets/js/composables/useBranding.spec.ts` (8) cover the central code the layer touches.

## Known limits

- **Branding is per installation.** Both directions use `Organization::default()`.
- **The accent needs a 3- or 6-digit hex.** Anything else resolves to `null`: no `style` attribute,
  absent from the payload, `theme-color` at `#111111`.
- **No cropping or framing.** Raster logo and cover re-encode at quality 80 up to 640 px wide (SVG
  sanitized, not rescaled), the share image to 1200, the favicon byte for byte.
- **Favicon is ICO and PNG only.** An SVG works as logo or cover, never as favicon.
- **Kameleon without an accent.** Its cover color still replaces `--color-highlight`; with an accent,
  branding wins.
- **A null or an empty string removes an image.** Omitting an image field from the payload keeps the stored file, so
  changing only the name or accent leaves logo, cover, favicon and share image untouched; the client
  sends `null` only when **Reset** is used.
- **`favicon_type` is unused.** No component reads it; `<link rel="icon">` in
  `resources/views/base.blade.php` declares `image/x-icon`.
