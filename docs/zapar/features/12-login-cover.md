---
description: Login cover, a brand column beside the native form on desktop and stacked on mobile, with one shared logo and no uploader or settings of its own.
---

# 12 — Login cover

- **Layer:** `feat/login-cover` — commit 17 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (slot `login.side`), `06` (brand name, description and logo), `04`
  (slot `login.banner`), `01c` (anonymous button) and `01d` (SSO).
- **Status:** delivered.

## What it does

Login stops being a centered card: on desktop a brand column sits on the left and the form on the
right; on mobile they stack. The cover shows the name and description from `06`, and the logo appears
once, above the card, with or without a cover. SSO, anonymous access and the divider group above the
credentials, inside the card. The layer adds no authentication: it recomposes the native screen without
duplicating the form, the consent or the password recovery.

Besides the module `resources/assets/js/features/login-cover/`, it touches `Auth.vue`, the new
`LoginMethods.vue` and `ResetPasswordForm.vue`, with their specs.

## How it works

1. Without a session, `/login` shows the cover, the logo and the form card.
2. Below 768 px they stack in that order, with vertical scroll when height runs short.
3. The card offers the methods first (Google/OpenID and **¡Sin registrarme!**), then the `o` divider,
   and email and password last.
4. The passkey sits below the card; the second factor and recovery keep cover and logo.
5. The new-password screen mounts no cover but keeps the logo and the `04` banner.
6. Without a component in `login.side`, login returns to one column.

| State | What you see |
|---|---|
| No component in `login.side` | One centered column; no `aside`; logo and methods stay. |
| Cover, desktop | Cover on the left, logo and form on the right. |
| Cover, mobile | Cover, logo and card stacked; vertical scroll, no horizontal scroll. |
| No SSO and no anonymous | No buttons and no divider; the credentials form comes straight away. |
| Anonymous only | Guest button and divider, no SSO buttons. |
| Second factor | Cover and logo; the right column shows the challenge. |
| Recovery (request) | Cover, logo and `ForgotPasswordForm`. |
| New password | Logo and `login.banner`, no cover. |
| Module off | Native single-column login, with no trace of the cover. |

```text
desktop >= 768 px                        mobile < 768 px
+--------------------+---------------+   +--------------------------+
| aside              | logo          |   | aside                    |
|  section login.side| login.banner  |   |   section login.side     |
|  h1 name           | methods       |   |   h1 name                |
|  description       | o divider     |   |   description            |
|  (no logo)         | email         |   |   (no logo)              |
|                    | password      |   +--------------------------+
+--------------------+---------------+   | logo                     |
                                         +--------------------------+
                                         | methods                  |
                                         | o divider                |
                                         | email                    |
                                         | password                 |
                                         +--------------------------+
```

## HTTP contract

None. The layer registers no routes, controllers or endpoints; authentication stays native.

## Settings

No `SettingGroup` and no writes. It reads the brand identity from `06` through `useBranding()` and owns
no managed images.

## Permissions

No abilities, policies or middleware. Anonymous access and SSO stay governed by `01c` and `01d`; the
cover captures and forwards no consent.

## Data model

No migrations and no tables. The layer is frontend composition over the brand and the auth slots.

## UI surface

| Piece | Path | Note |
|---|---|---|
| Registration | `resources/assets/js/features/login-cover/register.ts` | `addToHookSlot('login.side', LoginCover)` |
| Cover | `…/components/LoginCover.vue` | `<section>` with `aria-label`, `h1` and description; no logo |
| Layout | `resources/assets/js/components/auth/Auth.vue` | Columns, `aside`, single logo and `login.banner` |
| Methods | `resources/assets/js/components/auth/LoginMethods.vue` | SSO, `login-form.footer` and divider |
| New password | `resources/assets/js/components/auth/ResetPasswordForm.vue` | Logo and `login.banner` |

- `Auth.vue` mounts the `aside` only when `useHookSlot('login.side')` has components; `md:flex-row`
  sets the columns, and the root is `h-dvh` with `overflow-y-auto`.
- The logo lives at `Auth.vue:15`, before `login.banner`: `h-20 w-auto max-w-[180px] object-contain
  sm:h-24`, with `alt` equal to `ui.altText.logo` (`Logo`). Not decorative, not inside the cover.
- `LoginMethods.vue` renders `SsoLoginOptions`, the `login-form.footer` slot (`01c`'s anonymous
  button) and the `role="separator"` divider; `hasMethods` is true when `sso_providers` is not empty
  or `allow_anonymous === true`.
- The cover takes `md:w-80`, stacks full width on mobile and adds no controls; the name is the `h1` and
  the region is announced as `About {name}` / `Acerca de {name}`.

| Viewport | Behavior |
|---|---|
| 320–767 px | One column: cover, logo and card; vertical scroll. |
| 768 px and up | Two columns centered in `max-w-4xl`, with `md:gap-12`. |
| Short landscape or zoom | The `h-dvh` container with `overflow-y-auto` scrolls; nothing is clipped. |

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| `loginCover.*` | 2 | `en`/`es` complete | `region` and `eyebrow`; both are read |
| `ui.altText.logo` | 1 | — | Logo alt text, in the central catalog |

Name and description are brand values from `06`, not keys; the description falls back to `app.tagline`
when the brand defines none.

## Tests

| File | `it` blocks |
|---|---|
| `resources/assets/js/features/login-cover/components/LoginCover.spec.ts` | 4 |
| `resources/assets/js/features/login-cover/register.spec.ts` | 2 |
| `resources/assets/js/features/login-cover/locales/locales.spec.ts` | 1 |
| **Module total** | **7** |

| Central file | `it` blocks |
|---|---|
| `resources/assets/js/components/auth/Auth.spec.ts` | 16 |
| `resources/assets/js/components/auth/LoginMethods.spec.ts` | 4 |
| `resources/assets/js/components/auth/ResetPasswordForm.spec.ts` | 3 |

No backend tests: the layer has no PHP.

## Known limits

- **The cover has no logo.** `LoginCover.vue` renders only name, description and accent;
  `LoginCover.spec.ts` asserts no image; the logo belongs to `Auth.vue`.
- **The new password keeps the logo.** `ResetPasswordForm.vue` renders logo and `login.banner` but no
  `login.side`.
- **The logo stays out of the tab order.** It is an unfocusable image; Tab goes to the method buttons
  and the form.
- **No settings and no uploader.** The cover uploads and stores nothing and does not show the `cover`
  image from `06`: it is text.
- **The divider depends on configuration.** It draws only with SSO or anonymous access enabled.
- **The slot does not arbitrate.** Two components in `login.side` stack inside the `aside`, each with
  its own layout.
- **Central changes stay narrow.** It edits `Auth.vue`, adds `LoginMethods.vue`, adjusts
  `ResetPasswordForm.vue`; no router, global CSS or `types.d.ts`. The SSO templates and consent dialog
  only get a formatter newline.
