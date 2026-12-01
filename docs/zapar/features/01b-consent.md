---
description: Zapar's legal consent - one terms-and-privacy checkbox, two immutable acceptance rows per user, and the 403 consent_required gate on API mutations after a version change.
---

# 01b — Consent and legal

- **Layer:** `feat/consent` — commit 2 of 18 over `upstream/master`.
- **Depends on:** `base/zapar` (settings registry, i18n, shell hooks).
- **Precedes:** `01c` and `01d`, which reuse the consent and its service.
- **Status:** delivered.

## What it does

One checkbox accepts the terms and the privacy policy on every sign-up path and in the re-acceptance
dialog. The server writes two rows, one per document, with version, fingerprint and source, and
rejects mutations with `403 consent_required` after a configuration change. Settings → Server → Legal
manages the five values and shows the acceptance history. Age consent is gone; two documents remain.

## How it works

- **Invitation:** the invitee sees a fixed email, fills name and password, and ticks one checkbox with
  the "Read terms" and "Read privacy policy" links; without it the form errors and never calls the
  endpoint, and missing or invalid links block sign-up.
- **Settings → Server → Legal:** an Admin edits the two URLs, the two texts and the version, saves in
  one action, and browses the page history filtered by email. The API stores and returns the texts,
  but the interface shows only the links, with no i18n fallback.
- **Re-acceptance:** when the fingerprint changed, the dialog appears at sign-in; reads keep working
  and mutations are rejected until acceptance, which does not reload the session.

```text
API mutation
   |  EnsureConsentIsAccepted   403 consent_required while pending
   v
ConsentService::recordAcceptance
   |  one transaction: TERMS + PRIVACY
   v
consent_acceptances
```

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/consent/config` | Returns configuration, version, fingerprint and link state | Public |
| `GET` | `api/consent/status` | Returns `pending`, required documents, version and fingerprint | `auth` |
| `POST` | `api/consent/accept` | Records both documents with the current fingerprint | `auth` |
| `GET` | `api/settings/legal` | Reads the five values and the effective configuration | `auth` + `MANAGE_SETTINGS` |
| `PUT` | `api/settings/legal` | Saves the five values | `auth` + `MANAGE_SETTINGS` |
| `GET` | `api/settings/legal/acceptances` | History paginated by email | `auth` + `MANAGE_SETTINGS` |
| `POST` | `api/invitations/accept` | Creates the account after the check | Invitation token; `accept_terms` and `accept_privacy` |

## Settings

| Group | Key | Type | Default | Read by |
|---|---|---|---|---|
| `legal` | `terms_url` (`legal_terms_url`) | string ≤ 2048, nullable, http(s) or a `/` path | empty; falls back to `LEGAL_TERMS_URL` | `LegalSettingGroup::read()`, `ConsentService::configuration()` |
| `legal` | `privacy_url` (`legal_privacy_url`) | string ≤ 2048, nullable, http(s) or a `/` path | empty; falls back to `LEGAL_PRIVACY_URL` | `LegalSettingGroup::read()`, `ConsentService::configuration()` |
| `legal` | `terms_text` (`legal_terms_text`) | string ≤ 5000, nullable | empty | `LegalSettingGroup::read()`, `ConsentService::configuration()` |
| `legal` | `privacy_text` (`legal_privacy_text`) | string ≤ 5000, nullable | empty | `LegalSettingGroup::read()`, `ConsentService::configuration()` |
| `legal` | `version` (`legal_version`) | string ≤ 64, nullable | empty; falls back to `LEGAL_VERSION` | `LegalSettingGroup::read()`, `ConsentService::configuration()` |

Precedence is a non-empty stored value, then a non-empty environment variable, then nothing. The
texts have no environment variable. The fingerprint is `sha256` over `terms_url`, `terms_text`,
`privacy_url`, `privacy_text` and `version`, joined by `\n`, with empty values as the empty string.

## Permissions

| Piece | File:line | Effect |
|---|---|---|
| `EnsureConsentIsAccepted::handle` | `app/Features/Auth/Http/Middleware/EnsureConsentIsAccepted.php:21` | `403` with `code: consent_required` for mutations awaiting re-acceptance |
| Middleware exclusions | `app/Features/Auth/Http/Middleware/EnsureConsentIsAccepted.php:43` | `POST api/consent/accept`, `DELETE api/me` and the anonymous sign-in allow-list |
| `ConsentService::recordAcceptance` | `app/Features/Auth/Services/ConsentService.php:67` | Writes both documents in one transaction |
| `ConsentService::isPending` | `app/Features/Auth/Services/ConsentService.php:50` | No prior rows means no re-acceptance; no usable configuration either |
| `LegalConfiguration::fingerprint` | `app/Features/Auth/Values/LegalConfiguration.php:50` | Comparison key |
| `ShowLegalSettingsController` | `app/Features/Auth/Http/Controllers/ShowLegalSettingsController.php:25` | `MANAGE_SETTINGS` |
| `UpdateLegalSettingsController` | `app/Features/Auth/Http/Controllers/UpdateLegalSettingsController.php:26` | `MANAGE_SETTINGS` |
| `LegalAcceptancesController` | `app/Features/Auth/Http/Controllers/LegalAcceptancesController.php:25` | `MANAGE_SETTINGS` |
| `AcceptConsentRequest::rules` | `app/Features/Auth/Http/Requests/AcceptConsentRequest.php:11` | `terms` and `privacy` required |
| `AcceptUserInvitationRequest::rules` | `app/Http/Requests/API/AcceptUserInvitationRequest.php:18` | `accept_terms` and `accept_privacy` required |

The middleware is registered on the `api` group (`bootstrap/app.php:72`). `GET`, `HEAD` and `OPTIONS`
pass; the gate covers the API only, not `web` routes or audio.

## Data model

`app/Features/Auth/database/migrations/2026_11_27_000000_create_consent_acceptances_table.php`:

| Column | Type | Notes |
|---|---|---|
| `id` | big integer, primary | |
| `user_id` | unsigned integer | FK to `users`, cascade on delete |
| `document` | string(16) | `TERMS` or `PRIVACY` |
| `version` | string(64), nullable | label at acceptance |
| `fingerprint` | string(64) | fingerprint at acceptance |
| `source` | string(32) | `REGISTRATION`, `GOOGLE`, `ANONYMOUS`, `INVITATION` or `UPDATE` |
| `accepted_at` | timestamp | instant of acceptance |

Indexes `(user_id, document)`, `fingerprint` and `accepted_at`; no `created_at` or `updated_at`.
`2026_12_01_000000_remove_age_consent.php` deletes `AGE` rows and `legal_age_text`, with a no-op
`down()`. `ConsentSource::REGISTRATION` comes from `UpgradeDataService` on the v9.2 dump import
(`app/Services/Upgrade/UpgradeDataService.php:1929`); live paths use invitation, Google, anonymous or
`UPDATE`.

## UI surface

| Screen | Component | What it shows |
|---|---|---|
| Accept invitation | `resources/assets/js/components/invitation/AcceptInvitation.vue` | One check and the legal links |
| Shared consent | `resources/assets/js/components/consent/ConsentAgreement.vue` | Checkbox, caption, links and errors |
| Re-acceptance | `resources/assets/js/components/consent/ConsentGateDialog.vue` | Native dialog, accept or leave |
| Settings → Server → Legal | `resources/assets/js/components/screens/settings/LegalSettingGroup.vue` | Links, texts, version and history |
| History | `resources/assets/js/components/screens/settings/LegalAcceptanceHistory.vue` | Table paginated by email |
| Dialog mount | `resources/assets/js/features/consent/register.ts` | `app.top` and the `CONSENT_REQUIRED` event |

`resources/assets/js/components/screens/SettingsScreen.vue:143` imports the Legal tab, and
`getInstallSettingSections()` hides it without `MANAGE_SETTINGS`.

## i18n

`consent.*` in `resources/assets/js/locales/{en,es}.json` has 46 keys at 46/46 parity. Backend
messages live in `resources/lang/{en,es}/app.php` under `consent_` (14 keys, at parity).
`consent.form.terms` and `consent.form.privacy` are Settings `TextArea` placeholders, never sign-up text.

## Tests

Backend, 35: `tests/Feature/Consent/ConsentGateTest.php` 7,
`tests/Feature/Consent/InvitationConsentTest.php` 6, `tests/Feature/Consent/LegalSettingsTest.php` 8,
`tests/Feature/Consent/ConsentHistoryTest.php` 3,
`tests/Unit/Features/Auth/Services/ConsentServiceTest.php` 8,
`tests/Unit/Features/Auth/Rules/LegalUrlTest.php` 3.

Frontend, 13: `resources/assets/js/components/consent/ConsentGateDialog.spec.ts` 7,
`resources/assets/js/components/screens/settings/LegalAcceptanceHistory.spec.ts` 6.

Shared pieces are covered separately: `ConsentAgreement.spec.ts` (5), `LegalSettingGroup.spec.ts` (3),
`consentService.spec.ts` (7), `consentStore.spec.ts` (3) and `AcceptInvitation.spec.ts` (4).

## Known limits

- **Configured texts are never rendered.** `ConsentAgreement.vue` paints only the links; an empty text
  stays empty in the API.
- **Two documents, one check.** The check fills the two booleans each endpoint asks for
  (`terms`/`privacy`, `accept_terms`/`accept_privacy`, or `accepted` on Google). Sending only one to
  `consent/accept` gets `422`.
- **The middleware excludes more than two routes.** Besides accept and exit, it lets the anonymous
  sign-in allow-list through (`api/me`, `api/me/otp`, `api/me/two-factor-challenge`,
  `api/me/passkey-login`, `api/me/anonymous`, `api/invitations/accept`, `api/forgot-password` and
  `api/reset-password`) so an anonymous token can sign in for real.
- **`REGISTRATION` belongs to the v9.2 bridge.** There is no public sign-up; live paths use
  invitation, Google or an anonymous session.
- **The history hides anonymous accounts and the fingerprint.**
  `ConsentRepository::paginateAcceptances` filters `is_anonymous = false`; the payload exposes
  account, document, version, source and date.
- **The gate is API-only.** `web` routes and already-authorized streaming skip
  `EnsureConsentIsAccepted`.
- **The tab is not a module.** `LegalSettingGroup.vue` is wired in `SettingsScreen.vue`; `register.ts`
  mounts only the dialog.
