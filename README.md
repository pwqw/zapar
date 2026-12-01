# Zapar

Zapar is a fork of Koel v10 for a Spanish-language music and podcast platform. Koel's engine stays
(scanning, library, playback, radio, podcasts); the product layer is Zapar's: private by default,
verified publishing, anonymous sessions, SSO, per-installation branding and Spanish administration.
`main` is a linear stack of 18 layers over `upstream/master`, documented under
`docs/zapar/features/`.

## Five journeys

### Sign in

- **Consent and legal** (`feat/consent`, layer 2): one terms-and-privacy checkbox at sign-up and
  re-acceptance; two versioned documents with history; no age document.
- **Anonymous sessions** (`feat/anonymous-sessions`, layer 3): with `KOEL_ALLOW_ANONYMOUS`, a visitor
  plays public content account-free in an ephemeral read-only session that expires on inactivity and is
  pruned.
- **Google SSO** (`feat/google-sso`, layer 4): Plus; consent precedes the account, and the verified
  email links it.

### Listen

- **Encyclopedia** (`feat/encyclopedia`, layer 7): About panel for artists and albums: local
  description, explicit Last.fm or MusicBrainz loading.
- **Streaming** (`feat/streaming`, layer 8): radio and episodes play from the source, no proxy; the
  radio title comes from ICY, `media-src` from the visible origins.
- **My songs** (`feat/my-songs`, layer 12): your own screen with real totals, cursor pagination,
  persisted sort and your own queue.

### Publish and share

- **ACL and private visibility** (`feat/acl`, layer 1): five permissions, four roles; songs and radio
  start private; albums and artists derive from their songs; playlists have no visibility column;
  management scoped by inviter.
- **Verified publishing** (`feat/verified-publishing`, layer 6): only a `verified` account publishes or
  unpublishes songs and radio; only an Admin sets the flag; Plus plays no part; podcasts and episodes
  are public by design.
- **Shareable links** (`feat/share-metadata`, layer 16): canonical, Open Graph and Twitter Card in the
  initial HTML for song, album, artist, document, podcast, episode and radio; playlists excluded.

### Administer

- **Forced Plus** (`feat/forced-plus`, layer 5): `FORCE_PLUS_LICENSE` runs Plus without an external
  license, changing no permission or data.
- **Demo data** (`feat/demo-seeders`, layer 13): `php artisan dev:setup` rebuilds the database with
  eight accounts, artists, albums, radio and podcasts, verified and unverified.
- **Promo banners** (`feat/promo-banners`, layer 14): temporary messages in the About modal or footer
  bar, off by default, one per placement.
- **Remove Plus** (`feat/remove-plus`, layer 15): hides the commercial surface, Koel attribution and
  sponsors bar, keeping Plus capabilities.

### Present the installation

- **Welcome message** (`feat/welcome-message`, layer 9): configurable text over login, second factor
  and recovery, variables as safe links.
- **Embedded pages** (`feat/embedded-pages`, layer 10): public pages from Google Docs or elsewhere,
  published by slug, managed from Settings.
- **Branding** (`feat/branding`, layer 11): name, logo, cover, favicon, description, share image and
  accent color, with fallbacks.
- **Login cover** (`feat/login-cover`, layer 17): a brand column beside the native form, stacked on
  mobile, no uploader.

## The 18-layer stack

```text
upstream/master
 |
 +--  0  base/zapar             platform + scaffolding
 +--  1  feat/acl               ACL, private by default
 +--  2  feat/consent           legal consent
 +--  3  feat/anonymous-sessions
 +--  4  feat/google-sso
 +--  5  feat/forced-plus
 +--  6  feat/verified-publishing
 +--  7  feat/encyclopedia
 +--  8  feat/streaming
 +--  9  feat/welcome-message
 +-- 10  feat/embedded-pages
 +-- 11  feat/branding
 +-- 12  feat/my-songs
 +-- 13  feat/demo-seeders
 +-- 14  feat/promo-banners
 +-- 15  feat/remove-plus
 +-- 16  feat/share-metadata
 +-- 17  feat/login-cover       tip of main
```

`main` is 18 commits over `upstream/master`. The anchors (`base/zapar` and each
`feat/...`) are local review tips; `origin` receives `main` and the release tags only. Review a layer
by its own delta, never `merge-base`:

```bash
git diff feat/streaming~1..feat/streaming
```

No per-feature branches: a change enters its owning layer or becomes a new layer at the end. A
central file is legitimate when the page declares it.

## Run it locally

Only Docker and `make` are required; no PHP or Node on the host.

| Step | Command | What it does |
|---|---|---|
| Prepare | `make setup` | Builds the image, installs Composer and Node, and seeds the database. |
| Start | `make dev` | MariaDB + PHP 8.4 + asset watch on `http://localhost:8000`. |
| Test | `make test` | Frontend and backend suites. |
| Re-seed | `make data` | Recreates the database and seeds the demo when the Seeders module is in the tree. |
| List | `make help` | Lists the targets from the Makefile's `##` comments. |

`make dev` mounts the code and compiles in the container; no separate Vite. Demo admin:
`admin@zapar.test` / `zapar-demo`. `make data` recreates the local database; `make migrate` applies
migrations. Neither touches a real database.

## Documentation

- [`docs/zapar/README.md`](docs/zapar/README.md): overview and the 19-page index.
- [`docs/zapar/workflow.md`](docs/zapar/workflow.md): how a change joins the stack.
- [`docs/zapar/feature-modules.md`](docs/zapar/feature-modules.md): the module contract.
- [`docs/zapar/deploy.md`](docs/zapar/deploy.md): deploy by tag and rollback.
- [`AGENTS.md`](AGENTS.md): development and operations guide for agents.
