---
description: Google sign-in for the Android app - ID token verification against Google JWKS, consent before the account exists, 2FA preserved and the Play App Signing key as the human gate.
---

# 13 — Google mobile SSO

- **Layer:** `feat/google-mobile-sso` — commit 18 of 19 over `upstream/master`.
- **Depends on:** `01b` (consent service), `01d` (`SsoUser`, provisioner and the avatar rule) and
  `base/zapar` (Plus gate, helpers and configuration).
- **Status:** delivered.

## What it does

The Android app signs in with Google and posts the resulting ID token to the API. The server verifies
the token against Google's JWKS, links or reuses the account, and returns the same composite token the
password login returns. A first-time identity asks for consent before the account exists; accepting it
creates the account and the two `GOOGLE` acceptances in one transaction. Two-factor accounts get a
challenge instead of tokens, so this path never bypasses 2FA.

## How it works

1. **Verification.** `GoogleIdTokenVerifier` decodes the token with the RSA key that matches its `kid`
   from Google's published JWKS, then checks issuer, audience, expiry, subject, email and the verified
   flag. The JWKS response is cached for an hour.
2. **Known identity.** `SsoUserProvisioner::findKnown` resolves the account by `sso_id`/`sso_provider`
   or by verified email. The provisioner links it and refreshes the Google avatar only while the
   avatar is still Google's.
3. **New identity.** The response carries `requires_consent`, the identity and the legal links; no
   `users` row is written.
4. **Consent.** The client posts the same `id_token` plus the two accepted flags. The server verifies
   the token again, creates or links the account and records the acceptances with
   `ConsentSource::GOOGLE`.
5. **Two factors.** `AuthenticationService::logUserInOrStartTwoFactorChallenge` returns
   `two_factor` and `login_token` without an API token when the account has 2FA enabled.
6. **Unavailable legal setup.** When terms or privacy are not configured, a new identity cannot
   consent: the API answers `422 consent_unavailable` and creates nothing.

```text
POST api/me/google  { id_token }
   |  verifier: JWKS + iss + aud + exp + sub + email + email_verified
   v
known identity? -- yes --> 2FA? --> token + audio-token | two_factor + login_token
   | no
   v
200 requires_consent + sso_user + legal_urls
   v
POST api/me/google/consent  { id_token, terms, privacy }
   |  verify again, create/link account, TERMS + PRIVACY (GOOGLE)
   v
2FA? --> token + audio-token | two_factor + login_token
```

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `POST` | `api/me/google` | Verifies the ID token and signs in or asks for consent | `#[RequiresPlus]`; `throttle:10,1`; no `auth` middleware |
| `POST` | `api/me/google/consent` | Re-verifies the token, creates the account and records consent | `#[RequiresPlus]`; `throttle:10,1`; no `auth` middleware |

| Response | Body |
|---|---|
| `200` known identity | `{ token, audio-token }` |
| `200` two factors | `{ two_factor: true, login_token }` |
| `200` new identity | `{ requires_consent: true, sso_user: { provider, id, email, name, avatar }, legal_urls: { terms_url, privacy_url } }` |
| `401` | `{ message, code }` with `code` equal to `invalid_token` or `email_unverified` |
| `422` | `{ message, code }` with `code` equal to `consent_unavailable`; validation errors keep the standard shape |
| `429` | Throttle limit reached |

The `id_token` is the credential, so the routes carry no `auth` middleware. Both are listed in
`AnonymousSessionRoutes::ESTABLISHMENT_PATHS`, which lets a client holding an anonymous token establish
a real session, and in `app/Features/Auth/guard/endpoints.json`.

## Settings

No settings group: only environment configuration.

| Group | Key | Type | Default | Read by |
|---|---|---|---|---|
| `services.google` | `mobile_client_id` (`GOOGLE_MOBILE_CLIENT_ID`) | string | `NULL` | `GoogleIdTokenVerifier`, `sso_google_mobile_configured()` |
| `services.google` | `mobile_jwks_uri` (`GOOGLE_MOBILE_JWKS_URI`) | string | `https://www.googleapis.com/oauth2/v3/certs` | `GoogleIdTokenVerifier` |

`GOOGLE_MOBILE_CLIENT_ID` is the OAuth client id of the Android app, created with the SHA-1 of the
Play App Signing certificate. The app build receives the same value as `GOOGLE_SERVER_CLIENT_ID`.

## Permissions

| Piece | File:line | Effect |
|---|---|---|
| `GoogleIdTokenVerifier::verify` | `app/Features/Auth/Services/GoogleIdTokenVerifier.php:24` | Signature, expiry and JWKS lookup |
| `GoogleTokenClaims::fromToken` | `app/Features/Auth/Values/GoogleTokenClaims.php:19` | Issuer, audience, subject, email and verified flag |
| `GoogleMobileSsoService::login` | `app/Features/Auth/Services/GoogleMobileSsoService.php:29` | Known identity signs in; a new one asks for consent |
| `GoogleMobileSsoService::consent` | `app/Features/Auth/Services/GoogleMobileSsoService.php:56` | Account and consent in one transaction, then tokens |
| `GoogleMobileLoginController` | `app/Features/Auth/Http/Controllers/GoogleMobileLoginController.php:20` | `401` and `422` mapping, never a token in the message |
| `GoogleMobileConsentController` | `app/Features/Auth/Http/Controllers/GoogleMobileConsentController.php:20` | Same mapping for the consent call |
| `GoogleMobileLoginRequest::rules` | `app/Features/Auth/Http/Requests/GoogleMobileLoginRequest.php:14` | `id_token` required, string, max 4096 |
| `GoogleMobileConsentRequest::rules` | `app/Features/Auth/Http/Requests/GoogleMobileConsentRequest.php:14` | `id_token`, `terms` and `privacy` accepted |
| `sso_google_mobile_configured()` | `app/Helpers.php:187` | Non-empty `mobile_client_id` |

Both controllers carry `#[RequiresPlus]`, so Community answers `404` before any verification, as the
web SSO does. The service checks the configuration before touching Google.

## Data model

No migrations. The layer reuses `users.sso_id`, `users.sso_provider`, `users.avatar_source` and
`consent_acceptances` from `01b` and `01d`. Contrast with `01d`, no pending identity is stored in a
session: the client keeps the ID token and presents it again for consent.

## Tests

`tests/Feature/GoogleMobileSsoTest.php`, 12 tests: known identity, new identity without a row,
consent with both acceptances, unverified email, invalid signature, wrong audience, expired token,
missing subject, manual avatar preserved, 2FA challenge, legal configuration missing and throttle.

The suite generates an RSA pair per test, builds the matching JWKS and fakes the Google endpoint.

## Human gate

The OAuth client in Google Cloud Console must be an **Android** client whose SHA-1 belongs to the
Play App Signing certificate, not the local debug key. Without that fingerprint Google issues no ID
token for the published app. Creating the client, setting `GOOGLE_MOBILE_CLIENT_ID` on the server and
`GOOGLE_SERVER_CLIENT_ID` in the app build are human actions; this layer does neither.

## Known limits

- **No frontend.** The app is a separate repository; this layer only exposes the API.
- **Consent re-verifies the token.** The client cannot send identity fields of its own: only the
  accepted flags and the same `id_token`.
- **`email_verified` accepts a boolean or the string `"true"`.** Google sends the boolean; the string
  keeps older tokens working.
- **Consent for a known account is allowed.** It links the account and records a fresh acceptance;
  the normal client only reaches it for an identity the server has not seen.
- **No refresh token.** The app asks Google for a fresh ID token; this API does not store one.
