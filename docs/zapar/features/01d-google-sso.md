---
description: Google SSO as a Plus capability - consent before the account exists, linking by verified email, and the avatar rule.
---

# 01d — Google SSO

- **Layer:** `feat/google-sso` — commit 4 of 18 over `upstream/master`.
- **Depends on:** `01b` (consent) and `base/zapar` (Plus, web routes and session).
- **Precedes:** `12`, which groups the Google button among the login's alternative methods.
- **Status:** delivered.

## What it does

Google is a Plus capability: all five routes carry `#[RequiresPlus]` and answer `404` in Community. A
known identity signs in; a new one waits ten minutes behind a server-rendered consent page before the
account exists. Sign-up writes the account and two `GOOGLE` acceptances in one transaction, and a
manually uploaded avatar is never overwritten.

## How it works

1. **Login.** "Sign in with Google" goes to `/auth/google/redirect` with the current route as
   `redirect_uri`; no popup. The callback returns to the saved destination.
2. **Known account.** A matching `sso_id` + `sso_provider`, or a Google verified email that belongs
   to an account, links it and signs in.
3. **New account.** The identity waits in the session until the person accepts one checkbox on the
   consent page.
4. **Two factors.** A 2FA account gets a challenge; the login stays in the session and the shell
   exposes `window.KOEL.two_factor_login_token`.
5. **Cancel or failure.** The pending identity is cleared and login shows a readable notice, with no
   session and no account.
6. **Avatar.** The first sign-in stores the Google photo with `avatar_source = google`; later ones
   update it only while the source stays Google, and never clear it when Google sends none.

```text
GET /auth/google/redirect  --> save destination, start OAuth
   v
GET /auth/google/callback
   |  sso_id + sso_provider match?            --> session
   |  verified email belongs to an account?   --> link, session
   |  otherwise                               --> pending identity
   v
GET /auth/google/consent   one checkbox, legal links --> accepted
   v
POST /auth/google/consent  account + two acceptances (GOOGLE)
   v
session
```

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `/auth/google/redirect` | Save the destination and start OAuth | `#[RequiresPlus]`; `sso_google_configured()` |
| `GET` | `/auth/google/callback` | Resolve the identity and sign in or ask for consent | `#[RequiresPlus]`; `sso_google_configured()` |
| `GET` | `/auth/google/consent` | Render the consent page | `#[RequiresPlus]`; `sso_google_configured()`; pending identity |
| `POST` | `/auth/google/consent` | Create the account and record both acceptances | `#[RequiresPlus]`; `sso_google_configured()`; pending identity |
| `POST` | `/auth/google/consent/cancel` | Clear the identity and return to login | `#[RequiresPlus]` |

All five are web routes with `#[RequiresPlus]` (default `404`), absent in Community. The four that
touch the provider or the pending identity add `abort_unless(sso_google_configured(), 404)`; `cancel`
only clears the session.

## Settings

No settings group: the provider and the sign-up role are configuration.

| Group | Key | Type | Default | Read in |
|---|---|---|---|---|
| `services.google` | `enabled` (`SSO_GOOGLE_ENABLED`) | boolean | `true` | `sso_google_configured()` |
| `services.google` | `client_id` (`SSO_GOOGLE_CLIENT_ID`) | string | `NULL` | `sso_google_configured()` |
| `services.google` | `client_secret` (`SSO_GOOGLE_CLIENT_SECRET`) | string | `NULL` | `sso_google_configured()` |
| `services.google` | `redirect` (`SSO_GOOGLE_REDIRECT_URI`) | string | `NULL` | `sso_google_configured()` |
| `services.google` | `hd` (`SSO_GOOGLE_HOSTED_DOMAIN`) | string | `NULL` | `GoogleRedirectController` |
| `koel.sso` | `default_role` (`SSO_DEFAULT_ROLE`) | `Role` | `user` | `SsoUserProvisioner` |

Configured means `enabled` true, non-empty client ID, secret and redirect, and a `/` path or valid
`http(s)` redirect. `hd` is the optional hosted domain sent to Google.

## Permissions

| Piece | File:line | Effect |
|---|---|---|
| `RequiresPlus` | `app/Attributes/RequiresPlus.php:9` | Default code `404` |
| `RestrictPlusFeatures::handle` | `app/Http/Middleware/RestrictPlusFeatures.php:25` | Aborts with the attribute's code in Community |
| `sso_google_configured()` | `app/Helpers.php:162` | Complete provider or route not found |
| `GoogleSsoService::handleCallback` | `app/Services/Auth/GoogleSsoService.php:31` | Identity matching, errors and consent |
| `GoogleSsoService::completeConsent` | `app/Services/Auth/GoogleSsoService.php:62` | Sign-up transaction + two consent records |
| `SsoUserProvisioner::createOrUpdate` | `app/Services/Auth/SsoUserProvisioner.php:22` | Creates or links the account |
| `SsoUserProvisioner::findKnown` | `app/Services/Auth/SsoUserProvisioner.php:33` | Looks up by SSO and by verified email |
| `SsoSessionStore::PENDING_IDENTITY_TTL_SECONDS` | `app/Services/Auth/SsoSessionStore.php:14` | 600 seconds of life for the pending identity |
| `AcceptSsoConsentRequest::rules` | `app/Features/Auth/Http/Requests/AcceptSsoConsentRequest.php:11` | `accepted` required |

## Data model

| Table | Column | Type | Default |
|---|---|---|---|
| `users` | `sso_id`, `sso_provider` | nullable string | `NULL` (existing columns) |
| `users` | `avatar_source` | nullable string(16) | `NULL` |
| `consent_acceptances` | two rows | `TERMS` and `PRIVACY` | source `GOOGLE` |

`app/Features/Auth/database/migrations/2026_11_27_000001_add_avatar_source_to_users.php` adds the
column and backfills `'manual'` wherever an avatar is set. Sign-up writes account and acceptances in
one transaction; an unusable legal setup creates nothing and returns with
`sso_error=consent_unavailable`.

## UI surface

| Screen | Component | What it shows |
|---|---|---|
| Login | `resources/assets/js/components/auth/sso/SsoLoginOptions.vue` | Google button, notices and retry |
| Button | `resources/assets/js/components/auth/sso/GoogleLoginButton.vue` | Icon, "Connecting..." state and direct navigation |
| Consent | `resources/views/sso-consent.blade.php` | Single checkbox, links, accept and back |
| Shell | `resources/views/index.blade.php` | `sso_providers`, `sso_error`, `sso_notice` and `two_factor_login_token` |
| Providers | `resources/assets/js/components/auth/LoginMethods.vue` | Mounts the button inside the login card |

`resources/assets/js/composables/useSsoLogin.ts` is the OIDC popup; Google navigates the whole page
and does not use it.

## i18n

The `auth.*` namespace in `resources/assets/js/locales/{en,es}.json` has 98 keys at 98/98 parity.
Google's are `auth.loginWithGoogle`, `auth.connectingWithGoogle`, `auth.googleSignInFailed`,
`auth.googleSignInCancelled`, `auth.googleEmailMissing` and `auth.googleEmailUnverified`, plus shared
`auth.loginFailed` and `auth.tryAgain`. Blade uses `app.consent_` (14 keys, 14/14).

## Tests

Backend, 26: `tests/Feature/KoelPlus/SSO/GoogleTest.php` 17,
`tests/Feature/KoelPlus/ProxyAuthTest.php` 9; `ProxyAuthTest` does not test Google: it covers the
`SsoUserProvisioner` and `SsoUser` shared with the reverse proxy.

Frontend, 20: `resources/assets/js/components/auth/sso/SsoLoginOptions.spec.ts` 9,
`resources/assets/js/components/auth/sso/GoogleLoginButton.spec.ts` 3,
`resources/assets/js/composables/useSsoLogin.spec.ts` 8.

## Known limits

- **Google does not use `useSsoLogin`.** That composable is the OIDC popup; Google navigates to
  `/auth/google/redirect`.
- **`SSO_DEFAULT_ROLE` is not a closed list.** `config/koel.php` resolves it with `Role::tryFrom`, so
  `admin` and `manager` are accepted although the docs publish only `user` and `guest`.
- **Google's `email_verified` is not `users.verified`.** The first proves the email; the second is the
  publishing flag only an Admin sets, so an SSO sign-up cannot publish.
- **`POST /auth/google/consent/cancel` does not require a configured provider.** Its only gate is
  `#[RequiresPlus]`; the other four check `sso_google_configured()`.
- **The button does not ask about Plus in the UI.** `collect_sso_providers()` and `SsoLoginOptions.vue`
  only check configuration; in Community with Google credentials it shows and the click ends in
  `404`. The gate is on the routes.
- **The pending identity lives in the session.** It expires after 10 minutes; no user row or token
  exists until consent.
- **Consent is a Blade screen, not the `01b` Vue dialog.** It shares the service, fingerprint and
  messages, not the component.
- **A new account gets the configured role once.** The provisioner never reapplies `default_role`;
  later role changes belong to the ACL of `01a`.
