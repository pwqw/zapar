---
description: Index of the Zapar docs - what the product is, how to read one layer of the stack, and the 20 pages that document them.
---

# Zapar documentation

Zapar is a fork of Koel v10 for a Spanish-language music and podcast platform. `main` is a linear stack
of 19 layers over `upstream/master`: layer 0 (`base/zapar`) brings the platform and scaffolding, layers
1 to 18 add product capabilities. Layer 0 has two pages, `00` and `01`.

## The stack

```text
upstream/master
       |
       +--  0   base/zapar            platform + scaffolding
       +--  1   feat/acl              ACL, private by default
       +--  2   feat/consent          legal consent
       ...
       +-- 16   feat/share-metadata   canonical, Open Graph, Twitter
       +-- 17   feat/login-cover       login cover
       +-- 18   feat/google-mobile-sso Google sign-in for the Android app
       |
      main   <- tip of the stack: the product tree
```

## Reading a layer

Review a layer with its own delta, `git diff <anchor>~1..<anchor>`: `base/zapar` for layer 0,
`feat/streaming` for streaming, `feat/login-cover` for the last one. Never `merge-base`: `main` sits at
the tip, so an anchor's merge base is the anchor itself and the diff comes out empty. Anchors stay
local; `origin` receives `main` and the release tags, nothing else.

Each layer page declares the central files it touches. Ten of the 18 product anchors touch a central
file: ordinary in a linear stack, and fine while the delta is declared and reviewed.

## What Zapar does

- **Privacy and publishing.** Songs and radio stations carry `is_public` and start private; albums and
  artists surface through their songs; playlists have no visibility column. Only a `verified` account
  publishes or unpublishes, and only an Admin sets the flag; Plus plays no part. Podcasts and episodes
  are public by design, because their RSS needs public audio.
- **Access and identity.** Two consent documents, terms and privacy; no age document. Anonymous sessions
  are opt-in and read-only. Google SSO is Plus, with consent before sign-up, and `FORCE_PLUS_LICENSE`
  runs Plus without an external license.
- **The rest is a layer.** Playback from the source, the encyclopedia panel, branding, embedded pages,
  promo banners, share metadata and demo seeders. The table below is the map.

## Pages

| Page | Layer | What it covers |
|---|---|---|
| [`00 — Scaffolding`](features/00-scaffolding.md) | 0 | Docker environment, Make targets, guards, worktrees and CI/release. |
| [`01 — Platform`](features/01-platform.md) | 0 | Discovery, registries, settings, i18n, CSP, SEO and the shell seams. |
| [`01a — ACL and private-by-default visibility`](features/01a-acl.md) | 1 | Five permissions and four roles; private visibility, management scoped by inviter. |
| [`01b — Consent and legal`](features/01b-consent.md) | 2 | One terms-and-privacy checkbox with immutable history; no age document. |
| [`01c — Anonymous sessions`](features/01c-anonymous.md) | 3 | Anonymous listening to public content, idle expiry and pruning. |
| [`01d — Google SSO`](features/01d-google-sso.md) | 4 | Plus Google SSO, consent before sign-up, linking by verified email. |
| [`01e — Forced Plus`](features/01e-forced-plus.md) | 5 | `FORCE_PLUS_LICENSE`: Plus without an external license, no data or permission change. |
| [`01f — Verified publishing`](features/01f-verified-publishing.md) | 6 | `users.verified`: only a verified account publishes or unpublishes; only an Admin sets it. |
| [`02 — Encyclopedia`](features/02-encyclopedia.md) | 7 | About panel for artists and albums, loaded explicitly from Last.fm or MusicBrainz. |
| [`03 — Streaming`](features/03-streaming.md) | 8 | Radio and episodes straight from the source, ICY and `media-src`; no proxy, no signed URLs. |
| [`04 — Welcome message`](features/04-welcome-message.md) | 9 | Configurable text over login, second factor and recovery, with safe links. |
| [`05 — Embedded pages`](features/05-embedded-pages.md) | 10 | Public pages from Google Docs or another source, managed from Settings. |
| [`06 — Branding`](features/06-branding.md) | 11 | Name, logo, cover, favicon, description, share image and accent, with fallbacks. |
| [`07 — My songs`](features/07-my-songs.md) | 12 | Own-songs screen with totals, cursor pagination and queue. |
| [`08 — Demo seeders`](features/08-seeders.md) | 13 | `php artisan dev:setup`: eight accounts, demo artists, albums, radio and podcasts. |
| [`09 — Promo banners`](features/09-promo-banners.md) | 14 | Temporary messages in the About modal or the footer bar, off by default. |
| [`10 — Remove Plus`](features/10-remove-plus.md) | 15 | Hides the commercial surface and Koel attribution without dropping Plus capabilities. |
| [`11 — Share metadata`](features/11-share-metadata.md) | 16 | Clean URLs, canonical, Open Graph and Twitter Card for seven types; playlists excluded. |
| [`12 — Login cover`](features/12-login-cover.md) | 17 | Brand column beside the native form, stacked on mobile, with no uploader of its own. |
| [`13 — Google mobile SSO`](features/13-google-mobile-sso.md) | 18 | Android ID token verification, consent before the account, 2FA preserved. |

## Documents

Layer 0 carries all of `docs/zapar/`, documents and pages `00` and `01` alike; later layers add only
their own page.

| Document | What it covers |
|---|---|
| [`workflow.md`](workflow.md) | How a change joins the stack, the review cycle and the release. |
| [`feature-modules.md`](feature-modules.md) | Layout of `app/Features/<Module>/`: provider, settings, tests, page. |
| [`mapping.md`](mapping.md) | Which file belongs to each layer and where upstream conflicts fall. |
| [`decisions.md`](decisions.md) | Accepted decisions and their consequences. |
| [`deploy.md`](deploy.md) | Tag, on-host backup, migrations, data bridge profiles, smoke test and rollback. |
| [`testing.md`](testing.md) | The frontend, backend and guard gates. |
| [`upstream-sync.md`](upstream-sync.md) | How to bring in a new `upstream/master` and what to revalidate. |
| [`ui-seams.md`](ui-seams.md) | Slots, filters and surfaces a module uses without editing the shell. |
| [`acl-upstream-merge-strategy.md`](acl-upstream-merge-strategy.md) | Historical note: the v1 plan to migrate the legacy ACL to upstream's permission model. |
| [`v2-refactor.md`](v2-refactor.md) | Historical record of the v2 refactor and the two-level base the stack retired. |

Update a layer page in the same delta as the change that alters it. `AGENTS.md` at the repo root covers
the local environment and the rules that are not layer-specific.
