---
description: Share metadata, with Open Graph, Twitter Card and canonical for seven resource types, and generic noindex output for private, missing or playlist links.
---

# 11 — Share metadata

- **Layer:** `feat/share-metadata` — commit 16 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (hooks and discovery), `05` (the `embedded_pages` setting) and `06`
  (identity and brand share image).
- **Status:** delivered.

## What it does

Shareable links for song, album, artist, episode, podcast, radio and document carry Open Graph, Twitter
Card and canonical in the initial HTML, with no JavaScript. The layer adds **Copy link** to context
menus and detail headers, and answers with generic metadata plus `noindex` when the resource is not
public. Visibility is not a policy but a data query (`PublicResourceRegistry`), so a private resource
never leaks title, image or description.

It is a module (`app/Features/ShareMetadata/` and `resources/assets/js/features/share-metadata/`) plus a
new platform, `app/Seo/`. It touches centrals: `app/Helpers.php` (`seo_title`/`seo_head`),
`app/Hooks/Filter.php` (`RESOURCE_CAN_BE_SHARED`), the `Album`/`Artist` models with their builders and
repositories, `SongRepository` and `bootstrap/providers.php`.

## How it works

1. Sharing from the app copies the clean URL and shows `shareMetadata.link_copied`.
2. A recipient opens it without a session: the shell carries the resource metadata in `<head>`, and a
   social crawler reads title, description, absolute image, `og:type` and Twitter Card without Vue.
3. A private resource answers `404` anonymously; with a session, `200` with generic metadata and
   `noindex, follow`.
4. Without clean URLs the routes do not exist; the app works by hash and **Copy link** copies a `#/`
   URL with no preview.

| State | What you see |
|---|---|
| Public resource | Real metadata, canonical and image; a correct preview when shared. |
| Private resource | Normal app, brand metadata and `noindex`; no resource data. |
| Missing resource or malformed id | `404` with the app shell. |
| Playlist | Generic metadata and `noindex` always; no copy action. |
| No clean URLs | The app works by hash; there are no metadata routes. |
| Copied | `shareMetadata.link_copied` toast. |

```text
GET songs/{id}            (routes exist only with clean URLs)
   |
   v
ShareShellController
   |  type comes from the route, never from the id
   v
PublicResourceRegistry
   |  public     -> full metadata, indexable, canonical when clean URLs
   |  private    -> 404 anonymous; 200 + generic + noindex with a session
   |  missing    -> 404 with the app shell
   v
seo_head in <head>        (a crawler reads it without Vue)
```

## HTTP contract

Eight `GET` web routes, registered only with `koel.clean_urls.enabled`. All point at
`ShareShellController`, with no authentication middleware.

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `songs/{id}` | Shell with song metadata | Public |
| `GET` | `episodes/{id}` | Shell with episode metadata | Public |
| `GET` | `albums/{id}/{tab?}` | Shell with album metadata; tabs `songs`, `other-albums`, `information` | Public |
| `GET` | `artists/{id}/{tab?}` | Shell with artist metadata; tabs `songs`, `albums`, `information`, `events` | Public |
| `GET` | `playlists/{id}` | Generic shell with `noindex` | Public |
| `GET` | `podcasts/{id}` | Shell with podcast metadata | Public |
| `GET` | `radio/stations/{id}` | Shell with public radio metadata | Public |
| `GET` | `document/{slug}` | Shell with embedded page metadata | Public |

The status is `200` when the metadata is indexable or a session sees an existing resource, `404`
otherwise. A malformed id answers `404`; an unknown tab falls to the SPA fallback.

## Settings

The layer registers no `SettingGroup`. It reads two settings from other layers:

| Group | Key | Type | Default | Read in |
|---|---|---|---|---|
| `embedded-pages` | `embedded_pages` | array of pages | `[]` | `DocumentPageFinder::findBySlug()` |
| `branding-identity` | `branding` | brand identity | `06` defaults | `BrandingIdentityService::resolved()` |

No new environment variables; `APP_URL` sets the canonical and image origin.

## Permissions

No abilities and no policies. The table under Data model says what makes each type public, and a
private or missing resource gets the same generic answer.

## Data model

No migrations and no tables. Metadata is derived per request from the existing tables and the embedded
pages setting.

| Entity | Full, indexable metadata | Generic + `noindex` |
|---|---|---|
| Song | `is_public = true` and not an episode | Private, missing, or an episode requested as `/songs/{id}` |
| Album | Exists and has public songs | No public songs, missing, malformed id |
| Artist | Exists and has public songs | No public songs, missing, malformed id |
| Document | The slug exists in `embedded_pages` | Missing slug |
| Podcast | Any existing podcast | Missing or malformed |
| Episode | Any existing episode (ignores `is_public`) | A regular song requested as `/episodes/{id}`, missing |
| Radio | `is_public = true` | Private, missing |
| Playlist | — | Always |

Canonical appears only with `koel.clean_urls.enabled`; the image is absolute and falls back to the
brand share image when the resource has no cover or logo.

## UI surface

| Piece | Path | Note |
|---|---|---|
| Registration | `resources/assets/js/features/share-metadata/register.ts` | Slots, filters and the radio route |
| Menu item | `…/components/ShareResourceMenuItem.vue` | Slot `resource.context-menu` |
| Detail action | `…/components/ShareResourceAction.vue` | Slot `resource.detail.actions` |
| Legacy link notice | `…/components/LegacyLinkWarning.vue` | Only in the playables menu |
| Radio screen | `…/components/RadioStationScreen.vue` | `Radio.Station` through `Filter.SCREENS` |
| Share URL | `…/composables/useResourceShare.ts` | `is_shareable` and `is_public` per type |

- **Copy link** appears on seven types; a playlist stays disabled with `shareMetadata.not_available`,
  and so does an album or artist without public songs.
- `LegacyLinkWarning` mounts only in the playables context menu, without clean URLs.
- The radio route comes from `Filter.ROUTES`, its screen from `Filter.SCREENS`.

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| `shareMetadata.*` | 5 | `en`/`es` complete | `share`, `copy_link`, `link_copied`, `legacy_link_warning`, `not_available` |

The playables menu reuses central keys (`menu.playable.copyUrl`, `menu.playable.urlCopied`).

## Tests

| File | Methods |
|---|---|
| `tests/Feature/ArtistTest.php` | 27 |
| `tests/Feature/ShareMetadata/ShareMetadataTest.php` | 24 |
| `tests/Feature/AlbumTest.php` | 21 |
| `tests/Feature/Seo/SeoHeadTest.php` | 6 |
| `tests/Unit/Features/ShareMetadata/Csp/ShareMetadataCspTest.php` | 2 |
| `tests/Unit/Features/ShareMetadata/Seo/ShareMetadataResolverTest.php` | 2 |
| `tests/Feature/ShareMetadata/ShareMetadataTestWithCleanUrlsDisabledTest.php` | 1 |
| **Backend total** | **83** |

`AlbumTest` and `ArtistTest` cover `is_shareable` with and without public songs; `tests/Unit/Seo/*` adds
19 methods (102 with those files).

| File | `it` blocks |
|---|---|
| `…/components/ShareResourceMenuItem.spec.ts` | 7 |
| `…/components/LegacyLinkWarning.spec.ts` | 5 |
| `…/components/ShareResourceAction.spec.ts` | 5 |
| `…/register.spec.ts` | 5 |
| `…/locales/locales.spec.ts` | 2 |
| **Frontend total** | **24** (25 runs: one `it.each` covers two cases) |

## Known limits

- **A playlist is never shareable.** Not in `DEFAULT_SHAREABLE_TYPES`: generic metadata, disabled menu
  item, no public visibility.
- **The legacy warning is for playables only.** It registers on
  `Filter.PLAYABLE_CONTEXT_MENU_SECTIONS`; other menus copy a hashed URL with no preview and no
  warning.
- **A podcast does not link its source.** Only `EpisodeScreen.vue` renders it.
- **An episode requested as a song is not indexable.** The route decides the type, so `/songs/{id}`
  gets generic metadata even for a public episode.
- **An unknown tab is not a `404`.** `404` applies to ids; an unknown tab falls to the SPA fallback
  with `200`.
- **The module has no `guard/endpoints.json`.** Routes are audited against
  `scripts/guards/baselines/fork-routes.json`; seven of eight are there, and `radio/stations/{id}` is a
  new route `--write` blocks.
- **CSP adds no `data:`.** `ShareMetadataCsp` contributes `'self'` plus the exact origins of `app.url`,
  the image disk and the CDN; `data:` is in the base policy.
- **The body is not SSR.** Metadata travels in `<head>`; the rest hydrates in Vue.
- **No sitemap, no per-resource `robots.txt`, no metadata per organization or language.**
