---
description: Verified publishing - `users.verified` gates every visibility change on songs and radio stations, only an Admin sets it, and no role, license or Google email substitutes for it.
---

# 01f — Verified publishing

- **Layer:** `feat/verified-publishing` — commit 6 of 18 over `upstream/master`.
- **Depends on:** `01a` (`is_public`, policies and Admin verification) and `base/zapar`.
- **Precedes:** `08` (`users.verified` on the demo accounts) and `10` (publishing does not depend on the license).
- **Status:** delivered.

## What it does

Only a verified account can change the visibility of a song or a radio station. An Admin sets or
clears `users.verified`; the public-uploads preference applies only while the account is verified.
Albums, artists and playlists get no visibility column: the first two derive from songs, the third
from ownership or collaboration. Podcasts and episodes stay public, because their feed needs public
audio.

## How it works

1. **Admin → Settings → Users → edit account.** Only an Admin sees and sends the "Verified" checkbox;
   the account card shows the badge.
2. **Songs.** A verified account sees "Mark as private" or "Unmark as private" on its own songs, or on
   anyone's with `manage songs`. An unverified account does not see the option, and the API answers
   `403` if it forces it.
3. **Radio stations.** The "Accessible to all users" checkbox appears only with `verified`; creating
   or changing `is_public` requires `publish` on top of `create` or `update`.
4. **Uploads.** `make_uploads_public` is disabled with its help text for an unverified account. Even
   when on, an upload is born public only if `verified` is also true.
5. **Scan.** `koel:scan` creates private by default; `--public` is an explicit operator choice.

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `PUT` | `api/songs/publicize` | Marks songs public | `changeVisibility` per song |
| `PUT` | `api/songs/privatize` | Marks songs private | `changeVisibility` per song |
| `POST` | `api/radio/stations` | Creates a radio station | `create` + `publish` if `is_public` |
| `PUT` | `api/radio/stations/{station}` | Edits a radio station | `update` + `publish` if `is_public` changes |
| `PUT` | `api/users/{user}` | Sets or clears `verified` | `update` + `verify`; Admin only |

`PublicizeSongsController` and `PrivatizeSongsController` authorize `changeVisibility` per song before
writing; radio requires `publish` to create with `is_public` on, or to change it.

## Permissions

| Piece | File:line | Effect |
|---|---|---|
| `SongPolicy::changeVisibility` | `app/Policies/SongPolicy.php:32` | `verified` and (`MANAGE_SONGS` or ownership) |
| `RadioStationPolicy::publish` | `app/Policies/RadioStationPolicy.php:46` | `verified` only |
| `UserPolicy::verify` | `app/Policies/UserPolicy.php:44` | `ADMIN` only |
| `User::shouldPublishUploads` | `app/Models/User.php:151` | `verified && make_uploads_public` |
| `PublicizeSongsController` | `app/Http/Controllers/API/PublicizeSongsController.php:18` | Authorizes each song |
| `PrivatizeSongsController` | `app/Http/Controllers/API/PrivatizeSongsController.php:18` | Authorizes each song |
| `RadioStationController::store` | `app/Http/Controllers/API/RadioStationController.php:37` | `publish` if `is_public` |
| `RadioStationController::update` | `app/Http/Controllers/API/RadioStationController.php:51` | `publish` if the flag changes |
| `UserUpdateRequest::authorize` | `app/Http/Requests/API/UserUpdateRequest.php:34` | `verify` to touch `verified` |
| `usePolicies.canPublishSong` | `resources/assets/js/composables/usePolicies.ts:24` | Mirrors the same rule in the UI |
| `ScansAndStoresSong::scanAndStore` | `app/Services/Concerns/ScansAndStoresSong.php:29` | Applies `shouldPublishUploads()` to the upload |

```text
+----------------------------------------------------------------------+
| ONLY A VERIFIED ACCOUNT CHANGES VISIBILITY                           |
| An Admin sets users.verified; no role, license or Google email       |
| substitutes for it, and an SSO sign-up cannot publish on its own.    |
+----------------------------------------------------------------------+
```

## Data model

| Table | Column | Type | Default |
|---|---|---|---|
| `users` | `verified` | boolean | `false` |
| `songs` | `is_public` | indexed boolean | `false` |
| `radio_stations` | `is_public` | boolean | `false` |

`database/migrations/2026_11_30_120000_add_verified_to_users_table.php` adds `verified`, default
`false`, and backfills nobody. `make_uploads_public` is a preference in `users.preferences`, not a
column. Albums, artists and playlists have no column: the first two filter by visible songs, the third
by ownership or collaboration. Podcast episodes are `songs` rows that `PodcastService` inserts with
`is_public: true`.

## UI surface

| Screen | Component | What it shows |
|---|---|---|
| Song menu | `resources/assets/js/components/playable/context-menu/VisibilityItems.vue` | Mark private or unmark |
| Playable menu | `resources/assets/js/components/playable/PlayableContextMenu.vue` | Mounts the `visibility` section |
| Preferences | `resources/assets/js/components/profile-preferences/PreferencesForm.vue` | Public-uploads checkbox, disabled without `verified` |
| Radio creation | `resources/assets/js/components/radio/AddRadioStationForm.vue` | Public checkbox only with `verified` |
| Radio editing | `resources/assets/js/components/radio/EditRadioStationForm.vue` | The same checkbox |
| Account editing | `resources/assets/js/components/user/EditUserForm.vue` | "Verified" checkbox, Admin only |
| Account card | `resources/assets/js/components/user/UserCard.vue` | Verified badge |

## i18n

The shared catalog `resources/assets/js/locales/{en,es}.json` supplies
`menu.playable.markAsPrivate`, `menu.playable.unmarkAsPrivate`,
`preferences.makeUploadedPublic`, `preferences.makeUploadedPublicRequiresVerified`,
`users.verified`, `ui.tooltips.verified` and `radio.accessibleToAll`, at `en`/`es` parity.

## Tests

Backend, 55: `tests/Feature/KoelPlus/VerifiedPublishingTest.php` 9,
`tests/Feature/SongVisibilityTest.php` 5, `tests/Feature/RadioStationTest.php` 22,
`tests/Feature/UploadTest.php` 7, `tests/Feature/Commands/ScanCommandTest.php` 12.

Frontend, 70: `resources/assets/js/components/playable/PlayableContextMenu.spec.ts` 51 (4 at the
gate), `resources/assets/js/components/profile-preferences/PreferencesForm.spec.ts` 9 (1),
`resources/assets/js/components/radio/AddRadioStationForm.spec.ts` 3 (1),
`resources/assets/js/components/radio/EditRadioStationForm.spec.ts` 7 (0). Six frontend methods
exercise the gate.

## Known limits

- **`koel:scan --public` skips the gate.** The command has no user and does not check `verified`;
  `koel:scan:chunk --public` and the parallel scan do the same. This is the layer's real hole.
- **`changeVisibility` does not compare organization.** A verified user with `MANAGE_SONGS` can
  publish or privatize any song whose ID they know, even one they cannot see. The UI does not offer
  that case; the API does.
- **Albums, artists and playlists are not created private.** No visibility column, and no control to
  publish or hide them.
- **Podcasts do not pass the gate.** Their episodes are songs, inserted with `is_public: true` for the
  RSS feed.
- **The preference alone is not enough.** `make_uploads_public` on with an unverified account leaves
  the upload private; the UI disables the checkbox, but the server holds the rule.
- **A verified Admin can publish any song.** `changeVisibility` does not require ownership with
  `MANAGE_SONGS`; without `verified`, not even the Admin publishes.
- **A single Admin cannot mark themselves `verified`.** `UserPolicy::update` rejects self-editing and
  verification goes through `update`; a second Admin must mark the first. The column starts at
  `false`, with no backfill.
- **Verification is neither inherited nor bought.** No role, permission, Plus license or Google
  `email_verified` sets `users.verified`; only the Admin form or the API with `verify` does.
- **`radio.makePublic` is a dead key.** The radio checkbox uses `radio.accessibleToAll`.
