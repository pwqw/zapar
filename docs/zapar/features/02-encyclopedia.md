---
description: The About panel for artists and albums - local description plus an explicit Last.fm or MusicBrainz load, cached once per entity and cleared without touching local data.
---

# 02 — Encyclopedia

- **Layer:** `feat/encyclopedia` — commit 7 of 18 over `upstream/master`.
- **Depends on:** `base/zapar` (module contract, `License`, `Role`, `ImageStorage`) and `01-platform`
  (route registry, i18n and settings).
- **Status:** delivered.

## What it does

Adds the **About** panel for artists and albums: the local description, plus a Last.fm or MusicBrainz
biography or wiki you load on demand and can clear. One load per entity; with nothing to show or load,
the panel folds.

## How it works

1. Open an artist or album. The **About** tab mounts the panel in `full` mode; the quick-view SideSheet
   mounts it in `aside` mode.
2. A local description renders first, with no external call.
3. **Load information** appears when the entity is eligible, a provider is configured, you can manage it
   and no entry is stored.
4. While loading you get a skeleton and the loading label; after, the provider text, its source and, for
   albums, the track list.
5. **Clear encyclopedia data** asks for confirmation and returns to the initial state; the local
   description and hand-uploaded images stay.
6. With no data and no way to load, the panel folds; on the About tab the screen hides the section on
   `empty`.

| State | What the person sees |
|---|---|
| Local description only | The local text; no actions without a provider |
| Stored entry | Provider text, source link and album tracks |
| No data, can load | **Load information** |
| No data, cannot load | The panel folds |
| Loading | Skeleton, `aria-busy="true"` and the loading label |
| Load error | "We couldn't load the information." and **Try again** |
| No results | "We couldn't find information for this artist/album." and **Try again** |
| Clearing | Destructive button disabled until it finishes |

The track list is `AlbumTrackList`; long text collapses behind **Show more**/**Show less** past the
threshold or container overflow
(`resources/assets/js/features/encyclopedia/components/ExpandablePanelText.vue`).

```text
EncyclopediaPanel.vue
   |  GET    encyclopedia/artists/{artist}
   |  POST   encyclopedia/artists/{artist}/load
   |  DELETE encyclopedia/artists/{artist}
   v
EncyclopediaController::respond()
   |  own_description, eligible, provider_configured
   |  can_manage, entry, status
   v
LastfmService | MusicBrainzService | NullEncyclopedia
```

## HTTP contract

Six routes in `app/Features/Encyclopedia/routes/api.php`, under the `api` prefix with the `api`
middleware; all require `auth`.

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/encyclopedia/artists/{artist}` | Reads the local description and the stored entry | `auth` |
| `GET` | `api/encyclopedia/albums/{album}` | Same for the album | `auth` |
| `POST` | `api/encyclopedia/artists/{artist}/load` | Queries the provider and stores | `auth` + `manageEncyclopedia` |
| `POST` | `api/encyclopedia/albums/{album}/load` | Same for the album | `auth` + `manageEncyclopedia` |
| `DELETE` | `api/encyclopedia/artists/{artist}` | Deletes the entry and its derived image | `auth` + `manageEncyclopedia` |
| `DELETE` | `api/encyclopedia/albums/{album}` | Same for the album | `auth` + `manageEncyclopedia` |

Reads and loads share one six-key object from `EncyclopediaController::respond()`: `own_description`,
`eligible`, `provider_configured`, `can_manage`, `entry` and `status`. `entry` is `null` or an object
with `text`, `source_url`, `source_name`, `provider`, `image_url`, `tracks` and `fetched_at`. A load
returns the same envelope with `status` in `ok` or `no_results`, not a separate `{entry, status}`.

Reads always answer `status: "ok"`. `DELETE` answers `204` and is idempotent. Controlled failures answer
`{message, reason}` with `422 provider_not_configured`, `422 not_eligible` or `502 provider_failed`.

## Settings

No `SettingGroup`; `AppServiceProvider` picks the provider from these variables:

| Variable | Default | Read in |
|---|---|---|
| `LASTFM_API_KEY` + `LASTFM_API_SECRET` | Empty | `config/koel.php:154-155`; `LastfmService::enabled()` requires both |
| `USE_MUSICBRAINZ` | `true` | `config/koel.php:144`; `MusicBrainzService::enabled()` |
| `MUSICBRAINZ_USER_AGENT` | Empty | `config/koel.php:147`; `MusicBrainzService::userAgent()` |

If neither is enabled, the container injects `NullEncyclopedia` and `provider_configured` arrives as
`false`.

## Permissions

| Rule | Where | Effect |
|---|---|---|
| `manageEncyclopedia` | `app/Features/Encyclopedia/FeatureServiceProvider.php:18` | Community: any signed-in user. Plus: `ADMIN`, `MANAGER` or the entity owner |
| `auth` on the six routes | `app/Features/Encyclopedia/routes/api.php:6` | `401` without a session |
| `authorize('manageEncyclopedia', ...)` | `app/Features/Encyclopedia/Http/Controllers/EncyclopediaController.php:32,41,50,59` | `403` on load and delete |
| `RestrictAnonymousSession` | `app/Features/Auth/Http/Middleware/RestrictAnonymousSession.php:15-19,54` | An anonymous session can read (`GET`), but `POST` and `DELETE` land on `403` |

An anonymous session is a signed-in `User`: the middleware blocks only reads of `api/users*`,
`api/user*` and `api/settings*`, so `GET api/encyclopedia/...` answers `200` and, in Community,
`can_manage: true`. Mutations are not in `ALLOWED_MUTATIONS`.

## Data model

Migration
`app/Features/Encyclopedia/database/migrations/2026_11_28_000000_create_encyclopedia_entries_table.php`.

| Column | Type | Use |
|---|---|---|
| `id` | big integer | Primary key |
| `entity_type` | `varchar(16)` | `artist` or `album` (`EntityType`) |
| `entity_id` | `varchar(26)` | Entity ULID |
| `entity_name` | `varchar(255)` | Name the search used; rename guard |
| `text` | long text | Provider biography or wiki |
| `source_url` | `varchar(2048)`, nullable | Source page |
| `provider` | `varchar(32)` | `lastfm` or `musicbrainz` |
| `image_file` | `varchar(1024)`, nullable | Downloaded file, inside `ImageStorage` |
| `tracks` | JSON, nullable | `[{title, duration}]`, duration in seconds or `null` |
| `fetched_at` | timestamp | When the provider answered |

There is a unique index on `entity_type` + `entity_id`. The own description stays in
`artists.description` / `albums.description`.

## UI surface

| Piece | Path | Notes |
|---|---|---|
| Panel registration | `resources/assets/js/features/encyclopedia/register.ts` | `ENCYCLOPEDIA_INFO` filter with one variant per type |
| Panel | `resources/assets/js/features/encyclopedia/components/EncyclopediaPanel.vue` | States, load, delete and focus |
| Wrappers | `resources/assets/js/features/encyclopedia/components/ArtistEncyclopediaPanel.vue`, `resources/assets/js/features/encyclopedia/components/AlbumEncyclopediaPanel.vue` | Take `entity` and `mode` |
| Mount point | `resources/assets/js/components/artist/ArtistInfo.vue:41`, `resources/assets/js/components/album/AlbumInfo.vue:48` | Replace the native panel when the filter is registered |
| Screens | `resources/assets/js/components/screens/ArtistScreen.vue:92`, `resources/assets/js/components/screens/AlbumScreen.vue:78` | `full` mode on the About tab |
| Quick view | `resources/assets/js/components/layout/main-wrapper/side-sheet/SideSheet.vue:40,57` | `aside` mode |

In the embedded player (`layout === 'embed'`) the panel does not render.

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| `encyclopedia.*` | 19 | `en`/`es` complete | 17 read from the panel; nothing reads `confirm.action` or `cancel` |
| `encyclopedia::messages.*` | 3 | `en`/`es` complete | Messages for `not_eligible`, `provider_not_configured` and `provider_failed` |

## Tests

| File | Methods |
|---|---|
| `tests/Feature/Encyclopedia/LoadEncyclopediaTest.php` | 12 |
| `tests/Feature/Encyclopedia/ClearEncyclopediaTest.php` | 2 |
| `tests/Feature/Encyclopedia/ShowEncyclopediaTest.php` | 3 |
| `tests/Feature/Encyclopedia/CommunityAccessTest.php` | 3 |
| `tests/Feature/Encyclopedia/PlusPermissionTest.php` | 4 |
| **Backend total** | **24** |

| File | Methods |
|---|---|
| `resources/assets/js/features/encyclopedia/components/EncyclopediaPanel.spec.ts` | 8 |
| `resources/assets/js/features/encyclopedia/services/encyclopediaPanelService.spec.ts` | 1 (`it.each`, artist/album) |
| **Frontend total** | **9** |

Song visibility is another layer: its test lives in `tests/Feature/SongVisibilityTest.php`, not in
`tests/Feature/KoelPlus/SongVisibilityTest.php`.

## Known limits

- **Two dead keys.** `encyclopedia.confirm.action` and `encyclopedia.cancel` exist in the catalogs, but
  the dialog uses `dialogs.ok` and `dialogs.cancel`; they are not a UI contract.
- **`Provider::SPOTIFY` is unreachable.** The enum has three cases, but `detect()` only recognizes
  `LastfmService` and `MusicBrainzService`, and the container never binds Spotify to `Encyclopedia`.
- **A read can delete.** `entryFor()` calls `findFreshestEntry()`: when the stored name no longer matches
  the entity, the `GET` removes the row before answering `entry: null`. Deletion is not limited to the
  explicit load.
- **`image_url` is never painted.** The service downloads and exposes the provider image, but the panel
  only shows text, source and tracks; the derived image is stored and deleted without reaching the view.
- **The local description is interpolated as text.** The panel uses `{{ ownDescription }}`; a
  description stored as HTML shows its tags instead of rendering.
- **No editing, no importing.** The module does not edit the local description, pick a provider per
  entity, or import data in bulk.
- **No per-entity setting.** `provider_configured` is global: with a provider, every eligible entity
  offers the load.
