---
description: "`php artisan dev:setup` rebuilds a local database with eight demo accounts, artists, albums, radio and podcasts, refusing production and demanding --force beyond local."
---

# 08 — Demo seeders

- **Layer:** `feat/demo-seeders` — commit 13 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (settings and feature discovery) and `01f` (`users.verified`). It writes
  the `branding-identity` and `remove-plus` groups when `06` and `10` are present; when missing, it warns
  and moves on.
- **Status:** delivered.

## What it does

`php artisan dev:setup` rebuilds a local database with a full demo catalog and the settings that publish
it. It drops the database first: a development and test tool, never a live installation. It adds no
routes, controllers or endpoints: `app/Features/Seeders/` adds the command and its seeders, and
`FeatureServiceProvider::bootFeature()` registers only `DevSetupCommand::class`.

```text
php artisan dev:setup
   |
   +-- migrate:fresh    drops and rebuilds the schema
   +-- demo audio       app/Features/Seeders/resources/audio/demo.mp3
   +-- seeders
   |     +-- accounts   8: admin, manager, user, guest + 4 artists
   |     +-- artists    4, one album each
   |     +-- library    12 songs, 4 stations, 4 podcasts, 8 episodes
   |     +-- content    1 welcome message, 1 embedded page
   +-- feature hooks    branding, promo banners (no-op), remove plus
   +-- summary          Demo ready.
```

## How it works

1. `make data` finds the command with `php artisan list --raw` and runs `dev:setup --force`; if absent,
   `migrate:fresh` plus `koel:init`. Either way it ends with `koel:search:import`.
2. Without `--force` the command warns that it deletes the database and every demo audio file, then asks;
   the default answer is **no**.
3. `local`, `development` and `testing` need only that confirmation. `staging` also needs `--force` and
   the word `staging`. `production` always refuses.
4. After `migrate:fresh --force` it installs the demo audio, runs the seeders in order and runs the hooks:
   Branding, Promo Banner and Remove Plus.
5. The summary prints the URL, the eight accounts, the shared password, the counts and `Demo ready.`,
   even when a hook failed.

| State | What happens |
|---|---|
| `production` | Error and exit `1`; nothing is touched, not even with `--force`. |
| `staging` without `--force` or with another word | Error and exit `1`; the database stays intact. |
| Local without `--force`, answer **no** | `Cancelled. The database was left untouched.` and exit `0`. |
| `migrate:fresh` fails | `The database could not be rebuilt.` and exit `1`. |
| Hook unavailable | `<Name> is not installed. Skipping its demo content.` and it continues with the next. |
| Hook throws | `<Name> could not be seeded: <message>`; the summary still prints. |
| Demo audio unreadable | `Demo audio source <path> is not readable. Skipping media installation.` |
| Media root not writable | `Demo media could not be installed: <message>`; the rest of the seed continues. |
| Radio probe fails | A warning per station; the station is created anyway. |

## Settings

| Group | Key | Type | Default | Where it is read |
|---|---|---|---|---|
| — | `media_path` | string | `null` | `DemoMediaInstaller::rootPath()`: the stored value wins, then `koel.media_path`, then `storage/app/demo-media` |
| — | `welcome_message` | array `{body, variables}` | — | [04 — Welcome message](04-welcome-message.md) |
| — | `embedded_pages` | array of pages | — | [05 — Embedded pages](05-embedded-pages.md) |
| `branding-identity` | `branding` | array `{name, logo, cover, favicon, share_image}` | — | `06 — Branding`; the hook writes `Zapar Demo` |
| `remove-plus` | `remove_plus` | object of four booleans | all `false` | `10 — Remove Plus`; the hook leaves them `false` |

The `promo-banners` group is not written: its hook is a no-op.

## Permissions

The layer creates no permissions or roles: it assigns the native `admin`, `manager`, `user` and `guest`
with `syncRoles()` and no direct permissions. `Role::available()` decides whether `manager` and `guest`
exist; without Plus, `AccountSeeder` warns and uses `user`.

`users.verified` and `make_uploads_public` are written straight on the model
(`AccountSeeder::applyPublishingState()`), because the command is a local fixture. The API rule is
unchanged: `User::shouldPublishUploads()` is `verified && make_uploads_public`, and an unverified account
cannot enable the preference.

## Data model

No migrations or new tables: rows go into existing tables through natural keys, so runs do not duplicate
them.

| Table | Rows | Natural key |
|---|---|---|
| `users` | 8 | `email` |
| `artists` | 4 | `user_id` + `name` |
| `albums` | 4 | `user_id` + `artist_id` + `name` |
| `songs` (tracks) | 12 | `owner_id` + `path` |
| `radio_stations` | 4 | `user_id` + `url` |
| `podcasts` | 4 | `url` |
| `songs` (episodes) | 8 | `podcast_id` + `episode_guid` |

The summary checks these counts, plus one welcome message and one page, and warns on a shortfall. Songs,
stations and episodes are created with `is_public = true`; ordinary uploads keep their private default.
The only central edit is `database/factories/UserFactory.php`, adding `verified()` and `unverified()` for
the tests.

## UI surface

Console only. `DemoSummary` prints:

| Block | Content |
|---|---|
| Header | `Demo URL: <APP_URL>` |
| Accounts | One line per account with its email, plus `(verified)` on the verified ones |
| Credentials | `Password (all accounts)` and `zapar-demo` |
| Counts | Nine `Label  value` lines; warns when the real value is below the expected one |
| Closing | `Demo ready.` |

No Vue components, i18n catalogs or frontend assets. The audio fixture is
`app/Features/Seeders/resources/audio/demo.mp3`.

| Account | Email | Role | Verified |
|---|---|---|---|
| Admin | `admin@zapar.test` | `admin` | yes |
| Manager | `manager@zapar.test` | `manager`, or `user` without Plus | no |
| User | `user@zapar.test` | `user` | no |
| Guest | `guest@zapar.test` | `guest`, or `user` without Plus | no |
| Aurora Vale | `aurora@zapar.test` | `user` + artist profile | yes |
| Los Tambores | `tambores@zapar.test` | `user` + artist profile | no |
| Neon Harbor | `neon@zapar.test` | `user` + artist profile | no |
| Silvia Cruz | `silvia@zapar.test` | `user` + artist profile | no |

## i18n

No catalog: command messages are English in the code. Seeded Spanish is limited to the welcome message
body, HTML with `{demo}`, and titles like `Cumbia del Sur` or `Carta Abierta`.

## Tests

| File | Methods |
|---|---|
| `tests/Feature/Seeders/DevSetupCommandTest.php` | 18 |

No frontend tests: the layer has no frontend.

## Known limits

- **The banner hook is a no-op.** `PromoBannerHook::isAvailable()` returns `false` even with layer 14
  installed: every run prints `Promo Banner is not installed. Skipping its demo content.`
- **The radio probe only warns.** `RadioStreamConnector::connect($url, 3)` fails without changing station
  creation. `createRadioStation()` does its own `HEAD` (5 s connect, 10 s total, up to three redirects);
  `RadioStationOriginResolver::originOf($url)`, or `[]`, runs only when it throws.
- **It copies 20 audio files, not 12.** `DemoAccounts::audioSlugs()` returns the 12 song slugs plus 8
  episode ones, and the installer copies `songs/demo-<slug>.mp3` each. The 8 episode-named files go
  unused: every episode points at the same SoundHelix sample.
- **Podcast feeds are placeholders.** `feeds.zapar.test` URLs are never requested: the rows are created
  directly, and the `placehold.co` images are not downloaded.
- **No demo playlists or banners.** The inventory includes neither.
- **Degraded mode depends on the license.** Without Plus, `manager` and `guest` become `user`, shown as
  `Manager (as User — Plus required)`.
- **No email verification.** `email_verified_at` stays `null`; `users.verified` is `01f`'s publishing flag.
- **No data is kept.** Every run executes `migrate:fresh`; it never seeds over an existing database.
- **Never for production.** The refusal is unconditional, even with `--force`.
