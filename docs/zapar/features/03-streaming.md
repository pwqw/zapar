---
description: Radio, podcast episodes and songs play straight from the source - the browser or the app fetches the station, the enclosure or the stored file, and no server path carries audio.
---

# 03 — Streaming

- **Layer:** `feat/streaming` — commit 8 of 18 over `upstream/master`.
- **Depends on:** `base/zapar` (stations, episodes, `RadioService` and the `CspDirectiveRegistry` seam).
- **Status:** delivered.

## What it does

Radio and podcast episodes play straight from the provider: the browser fetches the station or the
enclosure, never Koel. The server only validates the URL, stores its origins and reflects them in
`media-src`. The radio proxy and its stream-url endpoint are gone; an episode plays the feed's enclosure,
not a signed URL. The now-playing title comes from ICY read server-side, with no audio relayed. Songs
follow the same rule: `GET /play/{songId}` serves the stored file, and FFmpeg runs only when a client
asks for a transcode.

**It is not a module.** There is no `app/Features/Streaming/`: the layer touches central files.

| Central file | What it adds |
|---|---|
| `app/Providers/RadioDirectPlaybackServiceProvider.php` | Visible station origins in `media-src` |
| `app/Providers/PodcastDirectPlaybackServiceProvider.php` | Origins of subscribed episodes in `media-src` |
| `bootstrap/providers.php:50-51` | Registration of both providers |
| `app/Http/Controllers/PlayController.php` | `/play/{songId}` serves the stored file; `/play/{songId}/1` forces a transcode |
| `app/Services/Radio/RadioMediaSources.php` | Origins per user, cached for 10 minutes |
| `app/Services/Radio/RadioStationOriginResolver.php` | Redirect chain, at most 3 hops |
| `app/Rules/SafeRadioStreamUrl.php` | Accepts a public plain-HTTP station; keeps the SSRF and redirect checks |
| `app/Services/Radio/IcyMetadataProbe.php` | ICY probe; never reads audio to play it |
| `app/Services/Podcast/PodcastMediaSources.php` | Origins of subscribed enclosures |
| `app/Services/Network/UrlOrigin.php` | Normalizes `scheme://host[:port]` |
| `database/migrations/2026_11_28_120000_add_stream_origins_to_radio_stations_table.php` | Column and backfill |
| `config/csp.php:26` | `CSP_MEDIA_SRC_MAX_ORIGINS` cap |
| `resources/assets/js/features/streaming/` | Screen, card, bar and composable |

## How it works

1. **Radio** in the sidebar opens `/radio/stations`; the screen is titled **Streaming**.
2. Each card plays; the list, search, sort, favorites and station creation are the existing controls
   (`ListFilter`, `RadioStationListSorter`, `RadioStationTable`, `AddRadioStationForm`).
3. On play the card sits at **Connecting…**, then shows the current track or **Live stream**, and the
   button becomes **Stop**.
4. `StreamingBar` mounts in the `app.top` slot while a station plays or an error stands, except on the
   Streaming screen itself, where it is hidden on purpose.
5. On an episode, **Play** uses the feed's enclosure and **Open source** opens the episode or audio page
   in a new tab.

| State | What the person sees |
|---|---|
| Loading the list | Skeletons with `role="status"` and `aria-busy="true"` |
| No stations | `radio.empty.title` and, if allowed, **Add station** |
| Connecting | **Connecting…** announced; the button is disabled |
| Playing | **Stop**, `aria-pressed="true"`, the track or **Live stream** |
| Network error | "This station could not be played." and **Try again** |
| Unsupported format | "This browser cannot play this format." and **Try again** |
| HTTP on an HTTPS page | The station is saved, but the web player shows "This station uses HTTP and cannot be played on an HTTPS page.", no retry; the Android app plays it natively |
| Host changed | "The station changed servers. Save it again.", no retry |

Audio never crosses the server; only the title does:

```text
audio  browser <audio>  --->  station host or feed enclosure
                             (origin allowed by media-src)

title  browser  --->  GET now-playing
                      controller  --->  IcyMetadataProbe  --->  ICY header
```

## Raw song playback

`GET /play/{songId}` serves the stored file byte-for-byte with its real `Content-Type` and `Range`
support. It never invokes FFmpeg, even for FLAC. `GET /play/{songId}/1` still forces a transcode.

`supports_transcoding` is still advertised by `/api/data`. The Android client does not branch on it;
playback uses the stored file or the station host.

## HTTP contract

The layer adds no routes; playback uses two existing ones:

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/radio/stations/{radioStation}/now-playing` | Fires the ICY probe and returns the cached title | `auth` + `access` on the station |
| `GET` | `play/{songId}/{transcode?}/{bitRate?}` | A song is served from storage with Range support; an episode answers `302` to the validated enclosure without relaying audio | `audio.auth` |

`StreamRadioController`, `FetchRadioStationStreamUrlController`, `RadioStreamProxy` and
`RadioStreamService` are removed. Neither controller was routed in `base/zapar`: `RemovedRadioProxyTest`
asserts a `404` that already was one, so the test proves nothing. What changes is that no path carries
radio or podcast audio through the server.

## Settings

No `SettingGroup`, only three environment variables:

| Variable | Default | Read in |
|---|---|---|
| `RADIO_METADATA_TIMEOUT` | `5` (minimum 1) | `config/koel.php:218`, `IcyMetadataProbe` |
| `RADIO_METADATA_CACHE_TTL` | `15` (minimum 1) | `config/koel.php:219`, `IcyMetadataProbe` |
| `CSP_MEDIA_SRC_MAX_ORIGINS` | `30` (minimum 8) | `config/csp.php:26`, `RadioMediaSources` and `PodcastMediaSources` |

## Permissions

| Rule | Where | Effect |
|---|---|---|
| Creating, editing and deleting stations | `app/Http/Controllers/API/RadioStationController.php:34,37,48,51,60` | The usual policies; the layer adds no abilities |
| Publishing a station | `app/Http/Controllers/API/RadioStationController.php:37,51` | `publish`, unchanged |
| `now-playing` | `app/Http/Controllers/API/RadioStationNowPlayingController.php:24` | `access` on the station |
| Origins per user | `RadioMediaSources::forUser()`, `PodcastMediaSources::forUser()` | Only the stations visible to that person or the podcasts they subscribed to |

The anonymous-session middleware is unchanged; the layer adds no permission or access restriction.

## Data model

Migration
`database/migrations/2026_11_28_120000_add_stream_origins_to_radio_stations_table.php`.

| Column | Type | Default | Use |
|---|---|---|---|
| `stream_origins` | JSON, nullable | `null` | `scheme://host[:port]` origins of the URL and of every redirect |

- The backfill walks existing stations in blocks of 500 and stores the origin of `url`; an invalid or
  non-`http(s)` URL stays `null`.
- `RadioService` recomputes the list when the station is created, when the URL changes, or when the
  origins are missing; a save that only touches other fields keeps them.
- `RadioStationResource` exposes `stream_origins` as an array (`[]` when `null`).
- Origins are revalidated while the policy is built: the database is treated as untrusted input.

## UI surface

| Piece | Path | Notes |
|---|---|---|
| Registration | `resources/assets/js/features/streaming/register.ts:11-24` | Points `radio-stations.index` at `Streaming.Index` and mounts the bar in `app.top` |
| Screen | `resources/assets/js/features/streaming/StreamingScreen.vue` | Reuses the base radio components |
| Card | `resources/assets/js/features/streaming/components/StreamingStationCard.vue` | Button with `aria-pressed`; warns that an HTTP stream cannot play on an HTTPS page |
| Bar | `resources/assets/js/features/streaming/components/StreamingBar.vue:47-57` | Hidden on `Streaming.Index`; **Open player** and **Stop** |
| Composable | `resources/assets/js/features/streaming/composables/useStreamingPlayback.ts` | Connection, 15 s timeout, errors and retry |
| Radio playback | `resources/assets/js/services/RadioPlaybackService.ts` | Its own `<audio>` element with `referrerpolicy="no-referrer"` |
| Episode playback | `resources/assets/js/services/QueuePlaybackService.ts` | Separate element, `preload="metadata"`, no `crossorigin` |
| Enclosure validation | `resources/assets/js/stores/playableStore.ts:85-111` | Scheme, allowed origin and mixed content |
| Source button | `resources/assets/js/components/screens/EpisodeScreen.vue:36-46` | `ui.buttons.openSource`, `target="_blank"` |
| Bar over the shell | `resources/assets/js/App.vue:19` | `HookSlot name="app.top"`, before `MainWrapper` |

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| module `streaming` (`screens.streamingIndex`, `radio.*`) | 14 | `en`/`es` complete | 14 read from the screen, the card or the bar |
| Reused base | 5 | — | `radio.addStation`, `radio.play`, `radio.stop`, `ui.loading`, `emptyStates.noFavoriteStations` |

`ui.buttons.openSource` already existed in the base; the button is not this layer's.

## Tests

| File | Methods |
|---|---|
| `tests/Feature/Radio/RadioStationOriginTest.php` | 11 |
| `tests/Feature/Support/RadioMediaSourcesCspTest.php` | 8 |
| `tests/Unit/Services/Radio/IcyMetadataProbeTest.php` | 11 |
| `tests/Feature/RadioStationNowPlayingTest.php` | 5 |
| `tests/Feature/EpisodeTest.php` | 4 |
| `tests/Feature/Radio/RemovedRadioProxyTest.php` | 3 |
| `tests/Feature/Podcast/PodcastMediaSourcesCspTest.php` | 2 |
| `tests/Feature/Migrations/BackfillStreamOriginsTest.php` | 2 |
| `tests/Unit/Services/Radio/RadioStationOriginResolverTest.php` | 1 |
| `tests/Integration/Services/RadioServiceTest.php` | 4 |
| `tests/Feature/SongPlayTest.php` | 10 |
| **Backend total** | **61** |

| File | Methods |
|---|---|
| `resources/assets/js/features/streaming/StreamingScreen.spec.ts` | 8 |
| `resources/assets/js/features/streaming/components/StreamingBar.spec.ts` | 8 |
| `resources/assets/js/features/streaming/components/StreamingStationCard.spec.ts` | 5 |
| `resources/assets/js/features/streaming/composables/useStreamingPlayback.spec.ts` | 3 |
| `resources/assets/js/features/streaming/locales/locales.spec.ts` | 2 |
| `resources/assets/js/features/streaming/register.spec.ts` | 1 |
| **New frontend total** | **27** |

Existing specs also change (`resources/assets/js/services/RadioPlaybackService.spec.ts`,
`resources/assets/js/services/QueuePlaybackService.spec.ts`,
`resources/assets/js/stores/playableStore.spec.ts`) to cover the dedicated element and direct playback.

## Known limits

- **The bar is invisible on Streaming.**
  `resources/assets/js/features/streaming/components/StreamingBar.vue:47-57` returns `visible = false`
  when the current screen is `Streaming.Index`; there the control sits on each card.
- **The sidebar says "Radio".** The item uses `sidebar.radio` and the route stays `/radio/stations`; only
  the screen title and the document say "Streaming".
- **The removal test proves nothing.** The deleted endpoints were never routed in this base; the `404`
  does not demonstrate the removal.
- **Nothing new in the library.** No entry of its own, no search, sort, favorites or creation: all of
  that comes from the base radio screen and is untouched.
- **The episode origin is not probed.** Only the stored enclosure origin enters `media-src`; if the
  provider redirects to another origin and CSP is enforced, the episode is blocked.
- **The origin list is trimmed.** Above `CSP_MEDIA_SRC_MAX_ORIGINS` it is sorted and cut, with a warning;
  the surplus stations or episodes stay out of the policy.
- **The episode sits outside Web Audio.** Its dedicated element does not pass through `audioService`, so
  the equalizer and the visualizer do not process it.
- **The ICY probe does not change playback.** `RADIO_METADATA_TIMEOUT` and `RADIO_METADATA_CACHE_TTL` only
  affect the title; audio always goes from the browser to the station.
