---
description: Promo banners, one short message in the About modal or a footer bar, off by default, with audience, dates, images, QR codes and browser-local dismissal.
---

# 09 — Promo banners

- **Layer:** `feat/promo-banners` — commit 14 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (settings registry, server tabs and UI slots).
- **Status:** delivered.

## What it does

An operator publishes a short message in two places that keep Koel's look: a section in the **About**
modal below the version, and a bar at the foot of the shell. Both start off, so an installation that
never opens the setting renders exactly what upstream does. One list serves the installation, in
**Settings → Server → Banners**.

## How it works

1. The admin opens **Banners**, creates one with **New banner** and picks placement, title, message,
   link, label, image, QR, audience and window.
2. **Save** sends the whole list; the server normalizes ids, stores images and answers with the list
   plus `deactivatedIds`, and the runtime re-reads `GET api/banners`, so both surfaces update without a
   reload.
3. A visitor sees at most one banner per placement — the first enabled one, inside its window, for
   their audience — and a dismissed footer bar returns only when `content_version` changes.

| State | What you see |
|---|---|
| No banners | No section in About and no bar; upstream's sponsorship bar stays as it is. |
| About banner active | Title, body, image, link and QR below the version. |
| Footer banner active | Bar with body, link and a close button when dismissible. |
| Empty list in Settings | `promoBanners.empty` and **New banner**. |
| Saving | Button disabled with `promoBanners.saving`; a toast when it finishes. |
| Validation error | One message per field, dates, link and QR combinations included. |
| Server error | Error toast; the edited list is kept. |
| Disabled, expired or other audience | The banner does not appear on its surface. |
| Dismissed | The bar stays away until `content_version` changes. |

```text
PromoBannersSettingGroup.vue
   |  PUT settings/promo-banners -> PromoBannerWriter::replace()
   |                                -> banners setting, deactivatedIds
   v
GET api/banners
   |  PromoBannerResolver: enabled + window + audience, one per placement
   v
PromoBannerRuntime.vue
   |  about_modal -> AboutBannerSection (slot about.version.footer)
   |  footer_bar  -> FooterBannerSlot   (slot footer.bar)
   v
BannerCard.vue / BannerBar.vue
```

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/banners` | Eligible banners, one per placement | Public |
| `GET` | `api/settings/promo-banners` | Full list for the editor | `auth` + `manage settings` |
| `PUT` | `api/settings/promo-banners` | Replaces the list and returns `{banners, deactivatedIds}` | `auth` + `manage settings` |

`GET api/banners` exposes the runtime shape only: `image_url` and `qr_image_url` instead of stored
file names, plus `content_version` and `dismissible`. All three endpoints live in
`app/Features/PromoBanners/guard/endpoints.json`.

## Settings

| Group | Key | Type | Default | Read in |
|---|---|---|---|---|
| `promo-banners` | `banners` | array of rows | `null` (empty list) | `PromoBannerRepository::all()`, `PromoBannersSettingGroup::read()` |

The tab id is `promo-banners`, its label `promoBanners.tab`. The group registers in
`app/Features/PromoBanners/FeatureServiceProvider.php:11-14`; `PromoBannerWriter` writes,
`PromoBannerResolver` selects.

## Permissions

| Rule | Where | Effect |
|---|---|---|
| Tab only with `manage settings` | `resources/assets/js/features/promo-banners/register.ts:15` | Without the ability, the tab is not added |
| Settings `GET` | `…/Http/Controllers/ShowPromoBannersSettingsController.php:23` | `403` without `Permission::MANAGE_SETTINGS` |
| Settings `PUT` | `…/Http/Controllers/UpdatePromoBannersSettingsController.php:24` | `403` without `Permission::MANAGE_SETTINGS` |
| Public list | `…/Http/Controllers/ListPromoBannersController.php` | Unauthenticated; resolves the visitor on every dispatch |

The hidden tab is not the check: a user with `manage settings` and no admin role passes.

## Data model

No migration. The group stores an array of rows in the `banners` setting, with no row per user.

| Field | Type | Default | Rule |
|---|---|---|---|
| `id` | ULID | generated | Kept when present; unknown or duplicate is replaced |
| `placement` | `about_modal` \| `footer_bar` | `about_modal` | Required |
| `title` | string | — | Required, max 120 |
| `body` | string | — | Required, max 1000; escaped, never parsed as HTML |
| `link_url` | string | `null` | `http(s)` or internal route; max 2048 |
| `link_label` | string | `null` | Max 60; falls back to `promoBanners.openLink` |
| `image` | data URL or stored name | `null` | PNG, JPEG or WebP up to 5 MB |
| `qr_mode` | `none` \| `generated` \| `uploaded` | `none` | `generated` needs a link; `uploaded` needs `qr_image` |
| `qr_image` | data URL or stored name | `null` | Same rules as `image` |
| `audience` | `all` \| `guests` \| `authenticated` | `all` | Resolved on the server |
| `starts_at`, `ends_at` | `Y-m-d\TH:i` | `null` | `ends_at` cannot precede `starts_at` |
| `enabled` | boolean | `false` | At most one active per placement |
| `dismissible` | boolean | `true` | Footer bar only |
| `content_version` | SHA-1 | derived | From placement, title, body, link, label, image and QR |

`ValidBannerImage` inspects `data:` values only, so a stored file name passes unchecked for existence,
type and size. The link rejects non-`http(s)` schemes, protocol-relative values (`//`) and embedded
credentials.

## UI surface

| Piece | Path | Note |
|---|---|---|
| Registration | `resources/assets/js/features/promo-banners/register.ts` | Tab, runtime and two slots |
| Runtime | `…/components/PromoBannerRuntime.vue` | In `app.top`, priority 50; claims `UiRegion.FOOTER_BAR` while a banner exists |
| About | `…/components/AboutBannerSection.vue` | Slot `about.version.footer`, mounted in `AboutKoelModal.vue:39` |
| Footer | `…/components/FooterBannerSlot.vue` | Slot `footer.bar`, mounted in `SupportKoel.vue:2` |
| Bar | `…/components/BannerBar.vue` | `role="region"` with `aria-label` equal to the title |
| Card | `…/components/BannerCard.vue` | `article` with an `h3` when it lands in About |
| Editor | `…/components/PromoBannersSettingGroup.vue` | List, form, confirmation and toast |
| Store | `…/stores/promoBannerStore.ts` | List and dismissal map in `localStorage` |

- The About section is a `<section>` labelled by the card's `h3`, so the modal title and focus stay
  untouched.
- Dismissal lives in `localStorage` under `dismissed-promo-banners`, keyed by banner id, valued by
  `content_version`.
- External links open with `target="_blank"` and `rel="noopener noreferrer"`; internal ones stay in
  the tab.
- A `generated` QR is drawn in the browser with `qrcode`; no external service is called.

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| `promoBanners.*` | 55 | `en`/`es` complete | Own catalog in `…/locales/{en,es}.json` |
| `promo-banners::messages.*` | 11 + 15 labels | `en`/`es` | Backend validation errors |

## Tests

| File | Methods |
|---|---|
| `tests/Feature/PromoBanners/PromoBannersValidationTest.php` | 12 |
| `tests/Feature/PromoBanners/PromoBannersSettingsTest.php` | 9 |
| `tests/Feature/PromoBanners/PromoBannersPublicListTest.php` | 8 |
| `tests/Feature/PromoBanners/PromoBannersImagesTest.php` | 4 |
| `tests/Unit/Features/PromoBanners/Values/BannerTest.php` | 7 |
| `tests/Unit/Features/PromoBanners/Rules/ValidBannerImageTest.php` | 6 |
| `tests/Unit/Features/PromoBanners/Services/PromoBannerResolverTest.php` | 5 |
| `tests/Unit/Features/PromoBanners/Rules/SafeBannerLinkTest.php` | 3 |
| **Backend total** | **54** |

| File | `it` blocks |
|---|---|
| `…/components/FooterBannerSlot.spec.ts` | 7 |
| `…/components/PromoBannersSettingGroup.spec.ts` | 6 |
| `…/components/BannerBar.spec.ts` | 5 |
| `…/components/PromoBannerRuntime.spec.ts` | 5 |
| `…/components/AboutBannerSection.spec.ts` | 4 |
| `…/composables/useBannerQrCode.spec.ts` | 4 |
| `…/stores/promoBannerStore.spec.ts` | 4 |
| `…/components/AboutKoelModalBannerSection.spec.ts` | 3 |
| `…/components/PromoBannerForm.spec.ts` | 3 |
| `…/register.spec.ts` | 3 |
| `…/services/promoBannerService.spec.ts` | 3 |
| `…/locales/locales.spec.ts` | 2 |
| `…/components/PromoBannerPreview.spec.ts` | 1 |
| **Frontend total** | **50** (52 runs: one `it.each` covers three cases) |

## Known limits

- **The server disables the later row.** `PromoBannerWriter::replace()` turns off the next enabled row
  of a placement and adds it to `deactivatedIds`; the first one wins. `toggleEnabled()` disables the
  siblings locally, so the normal UI sends one; `promoBanners.onlyOneActive` appears when the payload
  carries two, for example after ticking **Active** in the edit form.
- **Not every stored row is valid.** `PromoBannerRepository::all()` drops rows with an unknown
  `placement`, so they never reach the editor.
- **The stored image is not audited.** `ValidBannerImage` inspects `data:` values only; an invented
  file name passes. Size and type are checked on upload.
- **Dismissal is local.** Per browser, with no server state and no impression analytics; clearing
  `localStorage` restores the bar.
- **Dates use the server zone.** `starts_at` and `ends_at` compare against the server's `now()`; no
  per-user zone, no per-account scheduling.
- **No HTML.** Title and body are plain text; labels render escaped.
- **One bar, one banner.** A footer banner claims `UiRegion.FOOTER_BAR`; banners do not stack.
- **No history, no segmentation.** It is not a notification center.
