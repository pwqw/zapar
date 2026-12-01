---
description: The My Songs screen - your own uploads with real totals, cursor pagination and a 500-song queue, plus its anonymous-session and hidden-song edges.
---

# 07 — My songs

- **Layer:** `feat/my-songs` — commit 12 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (route filters, screens, sidebar) and `01c-anonymous`
  (`useAnonymousSession`).
- **Status:** delivered.

## What it does

A screen for the songs you uploaded. The header shows the real total and the summed duration; the list
pages 50 at a time by cursor, and the sort you set on a column header survives visits. **Play all**
queues the library in the current order, **Shuffle** uses `order=rand`; both cap at 500 and replace the
queue, not the loaded page.

## How it works

1. **My Songs** under **Your Library** opens `/my-songs`; summary and first page load in parallel, and
   the header shows `song_count` and `song_length`.
2. Reaching the end of the list asks for the next cursor and appends rows, keeping the visible ones.
3. **Refresh** returns to the first page, clears the selection and keeps the sort.

```text
MySongsScreen.vue
   |  GET my-songs/summary          -> song_count, song_length
   |  GET my-songs                  -> first page, 50 per cursor page
   |  GET my-songs/queue?limit=500  -> Play all / Shuffle
   v
MySongsRepository
   |  whereBelongsTo($user, 'owner')
   |  withUserContext() on list and queue, accessible() on summary
   v
songs
```

| State | What you see |
|---|---|
| First load | List skeleton with `role="status"` and `aria-busy` |
| Loading more | `ui.loading` under the list; rows stay interactive |
| No songs | `mySongs.empty`, header collapsed, no controls |
| Error | `mySongs.error` with **Try again**, which restarts the first page |
| Anonymous session | No sidebar entry; if the screen mounts, empty state and zero requests |

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/my-songs` | Cursor-paginated list, 50 per page | `auth` |
| `GET` | `api/my-songs/summary` | `{song_count, song_length}` across all your songs | `auth` |
| `GET` | `api/my-songs/queue` | Full queue in the requested order | `auth` |

- List: `sort` (comma-separated, default `songs.title_sort`), `order` (`asc`/`desc`), `cursor` (empty on
  the first page); answers `data`, `links`, `meta.next_cursor`, `meta.prev_cursor`, `meta.per_page`.
- Summary: no parameters, duration in seconds.
- Queue: `sort` (required unless `order=rand`), `order` (`asc`/`desc`/`rand`), `limit` (1-500, default
  500); returns a flat array of `SongResource`.

## Settings

No `SettingGroup`; the sort is the only persisted state, in `localStorage` under `my-songs`
(`usePersistedSort`).

## Permissions

| Rule | Where | Effect |
|---|---|---|
| `auth` on all three routes | `app/Features/MySongs/routes/api.php:8` | `401` without a session |
| Owner filter | `app/Features/MySongs/Repositories/MySongsRepository.php:28,37,54,66` | `whereBelongsTo($user, 'owner')` on list, summary and queue |
| ACL scope | `app/Features/MySongs/Repositories/MySongsRepository.php:26-28,37` | License and organization scope through `withUserContext()` (list, queue) and `accessible()` (summary) |
| Sidebar and route | `resources/assets/js/features/my-songs/register.ts:20,45-47` | Entry only when `isAnonymous` is `false`; guard `() => !isAnonymous.value` |
| Guard evaluation | `resources/assets/js/App.vue:115` | On init, a false route guard fires `notFound` |
| Screen cutoff | `resources/assets/js/features/my-songs/components/MySongsScreen.vue:129-133` | An anonymous session zeroes the summary and skips the API |

```text
+----------------------------------------------------------------------+
| THE OWNER FILTER IS UNCONDITIONAL                                    |
| An admin sees their own uploads, never anyone else's.                |
+----------------------------------------------------------------------+
```

## Data model

Everything comes from `songs`; no migration, no table of its own.

| Aspect | Rule |
|---|---|
| Type | `PlayableType::SONG` (episodes excluded) |
| Owner | `songs.owner_id` equal to the signed-in user |
| Access | `accessible()` from `SongBuilder`, by license and organization |
| Page size | 50, fixed in the repository |
| Queue | 500 max; `min($limit, 500)` |
| Hidden | List and summary include them; the queue excludes them with `whereNotHidden()` (Plus only) |

## UI surface

| Piece | Path | Notes |
|---|---|---|
| Registration | `resources/assets/js/features/my-songs/register.ts:14-47` | Route, screen and library entry |
| Route | `resources/assets/js/features/my-songs/register.ts:14-22` | `my-songs`, `/my-songs`, `MySongs`, `meta.guard` |
| Screen | `resources/assets/js/features/my-songs/components/MySongsScreen.vue` | Header, list, states, queue |
| List | `resources/assets/js/components/playable/playable-list/PlayableList.vue` | Renders `PlayableListHeader` inside |
| Controls | `resources/assets/js/components/playable/playable-list/PlayableListControls.vue` | `SongListControls` from `usePlayableListControls('MySongs', …)`; `filter: false`, `filterable: false`, `refresh` on |
| Service | `resources/assets/js/features/my-songs/services/mySongs.ts` | Wraps the three endpoints |
| Sidebar | `resources/assets/js/components/layout/main-wrapper/sidebar/SidebarYourLibrarySection.vue` | Consumes `Filter.LIBRARY_SIDEBAR_ITEMS` |

## i18n

`mySongs.*` has 4 keys (`title`, `empty`, `error`, `retry`), complete in `en` and `es`; all four are
read, and `ui.loading` covers incremental loading.

## Tests

Backend, 14: `tests/Feature/MySongs/ListMySongsTest.php` 7,
`tests/Feature/MySongs/MySongsQueueTest.php` 6, `tests/Feature/MySongs/AnonymousSessionTest.php` 1.

Frontend, 22: `resources/assets/js/features/my-songs/components/MySongsScreen.spec.ts` 10,
`resources/assets/js/features/my-songs/register.spec.ts` 7,
`resources/assets/js/features/my-songs/services/mySongs.spec.ts` 4,
`resources/assets/js/features/my-songs/locales.spec.ts` 1.

## Known limits

- **The list does not validate the sort column.** `CursorPaginatedListRequest` accepts any string: an
  unknown value reaches `SongBuilder::sortByOneColumn()`, breaks `Assert::oneOf(...)` and answers `500`,
  not `422`. Only the queue validates, through `QueueMySongsRequest` (`Rule::in`).
- **The total costs one extra request.** Cursor pagination returns none, so the header needs
  `GET my-songs/summary`.
- **No playback across screens.** The screen passes an empty `usePlayableList` context on purpose:
  `MySongs` is a valid `ScreenName`, but the queue it plays is its own and chains nothing.
- **The route guard runs at init.** A session that reaches `/my-songs` with the app already open stays
  and sees the empty state, with no requests.
- **List state does not survive.** The sort persists; scroll, selection and loaded rows do not.
- **Hidden songs differ per endpoint.** In Plus, list and summary include them and the queue does not,
  so the header total may not match what plays.
- **The queue uses the first sort column.** `firstSortField()` reads the first stored field only.
