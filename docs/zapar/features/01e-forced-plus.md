---
description: Forced Plus - `FORCE_PLUS_LICENSE` answers every capability check as Plus without an external license, and changes no stored data or permission.
---

# 01e — Forced Plus

- **Layer:** `feat/forced-plus` — commit 5 of 18 over `upstream/master`.
- **Depends on:** `base/zapar` (container binding and the About screen).
- **Precedes:** `10`, which reads `isForced` to hide the edition badge and the license.
- **Status:** delivered.

## What it does

With `FORCE_PLUS_LICENSE=true`, every capability check answers Plus without an external license. The
layer writes nothing and changes no role, permission or `users.verified`; it only resolves
capabilities. The About screen says Plus comes from configuration, hides the license identity and
drops the purchase button. Turn it off and a real license behaves as before, or Community returns.

## How it works

1. **Operator.** Set `FORCE_PLUS_LICENSE=true`, clear the config cache and restart the queue workers.
   No form, migration or table to touch.
2. **About screen.** With `PLUS_EDITION` visible, it shows "Plus features are enabled by
   configuration" instead of "Community"/"Plus" and the license; no client, email or key.
3. **Plus capabilities.** `MANAGER` and `GUEST` become available, and surfaces asking
   `License::isPlus()` resolve as Plus with no row in `licenses`.
4. **Turn off.** Remove the variable (or set it to `false`), clear the cache and restart; a valid real
   license is used again.

```text
FORCE_PLUS_LICENSE=true
   |
   v
AppServiceProvider  -- binds LicenseServiceInterface
   v
ForcedPlusLicenseService (decorates the real service)
   |  isPlus() -> true, isCommunity() -> false, isForced() -> true
   |  getStatus() -> LicenseStatus::noLicense()
   v
Plus surfaces: roles, license fields, About screen
```

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/data` | Exposes `koel_plus.active`, `koel_plus.forced` and the license fields | `auth`; license fields come back `null` |
| `POST` | `api/licenses/activate` | Tries to activate a license | `MANAGE_SETTINGS` + `LicensePolicy::activate`, which requires Community |

With the switch on, `koel_plus.active` and `koel_plus.forced` are `true`, while `short_key`,
`customer_name` and `customer_email` are `null`. Activation stays blocked: the installation no longer
resolves as Community.

## Settings

No settings group, no key editable from the interface.

| Group | Key | Type | Default | Read in |
|---|---|---|---|---|
| `koel` | `force_plus_license` (`FORCE_PLUS_LICENSE`) | boolean | `false` | `AppServiceProvider`, binding of `LicenseServiceInterface` |

## Permissions

| Piece | File:line | Effect |
|---|---|---|
| Conditional binding | `app/Providers/AppServiceProvider.php:98` | `ForcedPlusLicenseService` decorates the real service only when the key is on |
| `ForcedPlusLicenseService::isPlus` | `app/Services/License/ForcedPlusLicenseService.php:38` | `true` |
| `ForcedPlusLicenseService::isCommunity` | `app/Services/License/ForcedPlusLicenseService.php:43` | `false` |
| `ForcedPlusLicenseService::isForced` | `app/Services/License/ForcedPlusLicenseService.php:48` | `true` |
| `ForcedPlusLicenseService::getStatus` | `app/Services/License/ForcedPlusLicenseService.php:31` | Returns `LicenseStatus::noLicense()` without touching the network |
| `LicensePolicy::activate` | `app/Policies/LicensePolicy.php:11` | `MANAGE_SETTINGS` and `License::isCommunity()`; with forced Plus it always denies |
| `Role::available` | `app/Enums/Acl/Role.php:57` | Enables `MANAGER` and `GUEST` when `License::isPlus()` |

The decorator's `activate()` and `deactivate()` delegate to the real service; the policy, not
the service, blocks the write (`app/Services/License/ForcedPlusLicenseService.php:21`, `:26`).

## Data model

None: no table, no write to `licenses`, no stored role or permission. The whole effect is a runtime
resolution.

## UI surface

| Screen | Component | What it shows |
|---|---|---|
| About | `resources/assets/js/components/meta/AboutKoelModal.vue` | Configuration note, edition and license |
| Shared state | `resources/assets/js/composables/useKoelPlus.ts` | `isPlus`, `isForced` and the license fields |
| Store | `resources/assets/js/stores/commonStore.ts` | `koel_plus`, arriving from `api/data` |
| Surfaces | `resources/assets/js/config/uiSurfaces.ts` | `PLUS_UPGRADE` and `PLUS_EDITION` |

The upgrade button needs all four:
`!isForced && !isPlus && currentUserCan.manageSettings() && isVisible(UiSurface.PLUS_UPGRADE)`
(`AboutKoelModal.vue:32`).

## i18n

One new key, `meta.plusForced` ("Plus features are enabled by configuration."), at `en`/`es` parity in
`resources/assets/js/locales/{en,es}.json`. The license identity keys (`meta.licensedTo`,
`meta.licenseKey`) stay in the catalog, unrendered here.

## Tests

Backend, 8: `tests/Feature/ForcedPlusLicenseTest.php` 6,
`tests/Unit/Services/License/ForcedPlusLicenseServiceTest.php` 2. Frontend, 11:
`resources/assets/js/components/meta/AboutKoelModal.spec.ts` 11.

## Known limits

- **It is not a permission.** It marks nobody `verified`, changes no stored role or permission and
  publishes nothing; an unverified user still cannot publish.
- **The license write is blocked in the policy, not the service.** `activate()` and `deactivate()`
  delegate all the same; a direct call from your own code writes the license even in forced mode.
- **`getStatus()` does not validate.** It returns an empty license without network access, so the UI
  shows no client, email or key.
- **The upgrade button has four conditions.** `isForced` is not enough: it also needs `isPlus`,
  `manageSettings()` and `PLUS_UPGRADE`.
- **Plus roles appear but are not granted.** `Role::available()` enables `MANAGER` and `GUEST`; no
  existing user changes role.
- **The key is read when the service resolves.** Changing it without clearing the config cache or
  restarting workers keeps the old value.
