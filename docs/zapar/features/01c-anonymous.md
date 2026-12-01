---
description: Anonymous sessions in Zapar - opt-in public listening without an account, consent recorded, idle expiry, read-only limits and the pruning that follows the flag.
---

# 01c — Anonymous sessions

- **Layer:** `feat/anonymous-sessions` — commit 3 of 18 over `upstream/master`.
- **Depends on:** `01b` (checkbox, fingerprint and consent draft) and `base/zapar`.
- **Precedes:** `07` (uses `useAnonymousSession`) and `12` (mounts the anonymous button among the login
  methods).
- **Status:** delivered.

## What it does

A visitor can listen to public content without creating an account when the operator enables
`KOEL_ALLOW_ANONYMOUS`. The session is an ephemeral `users` row with `is_anonymous`, authenticated by
the normal token, carrying the `01b` consent and an inactivity expiry. It is read-only: it cannot
publish, download, upload, create playlists or touch settings.

## How it works

- **Login:** with the feature on, a full-width destructive "¡Sin registrarme!" button opens a dialog
  with one check and the legal links; without the check the endpoint is never called, and invalid
  links block submission.
- **Active session:** a `role="status"` band announces public-only content and offers "Crear cuenta",
  which opens the real auth screen in an overlay; "Seguir escuchando como invitado" closes it without
  touching the anonymous token.
- **Navigation:** the profile menu hides Settings and the router rejects the direct route. Playable
  context menus lose favorites, hide, rating, visibility, share, manage and MusicBrainz.
- **Expiry:** `last_activity_at` refreshes at most once a minute; past the lifetime the next API
  request answers `401` with `code: anonymous_session_expired` and the session is deleted.

```text
POST api/me/anonymous      public, throttle:10,1
   |  flag off: 404         flag on: ephemeral users row + token
   v
next api/* request
   |  EnsureAnonymousSessionIsActive   refresh, or 401 on expiry
   |  RestrictAnonymousSession         403 outside the allow-list
   |  FeatureServiceProvider           access, download, upload
```

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `POST` | `api/me/anonymous` | Creates the anonymous row and returns the composite token | Public; `throttle:10,1`; `404` when the feature is off |
| Any | `api/*` | Reads or mutates inside the session | Anonymous token; `401 anonymous_session_expired` when expired; `403` on denied reads or mutations outside the allow-list |

`POST api/me/anonymous` accepts `terms` and `privacy` (both `accepted`) and an optional `locale` of
`en` or `es`. It does not use `auth`, so it never answers `401` itself. That route is the module's
only entry in `app/Features/Auth/guard/endpoints.json`.

## Settings

No settings group: both keys are environment configuration in `config/koel.php`, and
`KOEL_ALLOW_ANONYMOUS=true` enables sign-up.

| Group | Key | Type | Default | Read by |
|---|---|---|---|---|
| `koel.misc` | `allow_anonymous` (`KOEL_ALLOW_ANONYMOUS`) | boolean | `false` | `EnsureAnonymousSessionsAllowed`, `AnonymousSessionService` |
| `koel.misc` | `anonymous_session_lifetime` (`KOEL_ANONYMOUS_SESSION_LIFETIME`) | integer, hours | `48`, minimum `1` | `AnonymousSessionService::isExpired()`, `::pruneExpired()` |

## Permissions

| Piece | File:line | Effect |
|---|---|---|
| `EnsureAnonymousSessionIsActive::handle` | `app/Features/Auth/Http/Middleware/EnsureAnonymousSessionIsActive.php:19` | Expires the session or refreshes activity |
| `RestrictAnonymousSession::handle` | `app/Features/Auth/Http/Middleware/RestrictAnonymousSession.php:35` | Denies user and settings reads, and mutations outside the allow-list |
| `EnsureAnonymousSessionsAllowed::handle` | `app/Features/Auth/Http/Middleware/EnsureAnonymousSessionsAllowed.php:18` | `404` when the feature is off |
| `FeatureServiceProvider::abilities` | `app/Features/Auth/FeatureServiceProvider.php:27` | `access` rejects private songs |
| `FeatureServiceProvider::abilities` | `app/Features/Auth/FeatureServiceProvider.php:34-35` | `download` and `upload` deny the anonymous session |
| Settings guard | `resources/assets/js/config/routes.ts:10` | `canAccessSettings` requires a real account |
| UI filters | `resources/assets/js/features/anonymous/filters.ts:31` | Hides context menu sections |

`EnsureAnonymousSessionIsActive` and `RestrictAnonymousSession` are registered on the `api` group
(`bootstrap/app.php:70-71`); `EnsureAnonymousSessionsAllowed` sits on the route.

## Data model

`app/Features/Auth/database/migrations/2026_11_28_000000_add_anonymous_session_columns_to_users_table.php`
adds two columns to `users`; there is no new table.

| Column | Type | Default |
|---|---|---|
| `is_anonymous` | boolean, not nullable | `false` |
| `last_activity_at` | timestamp, nullable | `NULL` |

`users_anonymous_activity_index` covers `(is_anonymous, last_activity_at)`. The model casts
`is_anonymous` to boolean and `last_activity_at` to datetime; `UserBuilder` exposes `whereAnonymous()`
and `whereNotAnonymous()`. The user takes the translated `auth::anonymous.user_name` and the email
`anonymous+<uuid>@anonymous.invalid`; consent is drafted and transferred when the row is created.

## UI surface

| Screen | Component | What it shows |
|---|---|---|
| Login | `resources/assets/js/features/anonymous/components/AnonymousLoginButton.vue` | Destructive button, only with the feature on |
| Sign-up dialog | `resources/assets/js/features/anonymous/components/AnonymousConsentDialog.vue` | One check, links, configuration error and retry |
| Session band | `resources/assets/js/features/anonymous/components/AnonymousSessionBanner.vue` | Public-content notice and "Crear cuenta" |
| Account overlay | `resources/assets/js/features/anonymous/components/AnonymousAuthScreen.vue` | Mounts the real `Auth` full screen |
| Escape | `resources/assets/js/features/anonymous/components/AnonymousEscapeBar.vue` | "Seguir escuchando como invitado" |
| Profile menu | `resources/assets/js/components/layout/main-wrapper/side-sheet/ProfileDropdown.vue` | Hides Settings for the anonymous session |

`resources/assets/js/features/anonymous/register.ts` wires it: the button in `login-form.footer`, the
escape bar in `login.banner`, and the band and overlay in `app.top`.

## i18n

`anonymous.*` has 12 keys in `resources/assets/js/features/anonymous/locales/{en,es}.json`, not in the
shared catalogs, at 12/12 parity. The backend uses
`app/Features/Auth/resources/lang/{en,es}/anonymous.php` for `user_name`, `forbidden` and `session_expired`.

## Tests

Backend, 17: `tests/Feature/Auth/AnonymousSessionTest.php` 17.

Frontend, 20: `resources/assets/js/features/anonymous/components/AnonymousConsentDialog.spec.ts` 6,
`resources/assets/js/features/anonymous/components/AnonymousLoginButton.spec.ts` 3,
`resources/assets/js/features/anonymous/components/AnonymousSessionBanner.spec.ts` 3,
`resources/assets/js/features/anonymous/components/AnonymousAuthScreen.spec.ts` 1,
`resources/assets/js/features/anonymous/composables/useAnonymousSession.spec.ts` 2,
`resources/assets/js/features/anonymous/filters.spec.ts` 3,
`resources/assets/js/features/anonymous/guards.spec.ts` 2.

## Known limits

- **Two documents, one check.** The session accepts `TERMS` and `PRIVACY` with the `01b` checkbox; no
  third document, no second or third check.
- **No new `guest` role.** It is a flag on an ephemeral row; `Role::default()` stays `USER`, and only
  `is_anonymous` sets it apart.
- **No new table.** Everything lives in `users` and `consent_acceptances`; deleting the session
  deletes its tokens and consent rows.
- **The allow-list is by prefix, not a policy.** `RestrictAnonymousSession` blocks `api/users*`,
  `api/user*` and `api/settings*` and limits mutations to a list; other reads rely on the public
  content builders and `access`.
- **Expiry is evaluated in the API.** Authorized audio is not cut on expiry; the session ends on the
  next API request.
- **`anonymous.error.forbidden` is a dead key.** No component reads it; the backend uses
  `auth::anonymous.forbidden`.
- **The Settings guard is specific.** `resources/assets/js/config/routes.ts` denies Settings to the
  anonymous session only; the rest relies on policy filters and middleware.
- **With the flag off, pruning deletes every anonymous row.** With it on, only rows whose activity is
  past the lifetime are deleted.
