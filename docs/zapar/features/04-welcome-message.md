---
description: The operator's message above the login form, second factor and password recovery - one installation-wide body with safe `{name}` links, blank when unset.
---

# 04 — Welcome message

- **Layer:** `feat/welcome-message` — commit 9 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (`SettingGroup` registration, module i18n and hook slots).
- **Precedes:** `12`, which composes the login with the banner in the `login.banner` slot.
- **Status:** delivered.

## What it does

Lets the operator write a message above the sign-in form, before the second factor and password
recovery. `{name}` variables render as safe links, and the message is one installation setting shared by
every account and language. An empty message leaves no gap.

## How it works

1. Settings → Server → **Welcome Message**. The tab exists only with `manageSettings`.
2. The form has a text area, a variable list with name and URL, add and remove buttons, and a reference
   for the named variables.
3. **Save** stores body and list; the server returns the fresh read and the module refreshes its cache.
4. On the login it mounts in the `login.banner` slot, above the second factor, "forgot my password" or
   the credentials; also on the new-password screen.
5. When `login.side` has content (the cover from `feat/login-cover` does here),
   `resources/assets/js/components/auth/Auth.vue` uses two columns on desktop: cover left, message and
   form right. On mobile, cover, message and form stack.

```text
+------------------------------------+-----------------------------------+
|  brand cover (login.side)          |  Welcome message                  |
|                                    |  (login.banner)                   |
|  name, description, logo           |                                   |
|                                    |  Sign in                          |
|                                    |                                   |
|                                    |  Email     [_____________]        |
|                                    |  Password  [_____________]        |
|                                    |                                   |
|                                    |  Forgot password                  |
|                                    |  [ Sign in ]                      |
+------------------------------------+-----------------------------------+
```

Render rules:

- Line breaks become `<br>`.
- `{name}` with an `http(s)` URL becomes a link that opens in a new tab with `rel="noopener noreferrer"`.
- `{name}` with an internal path starting with a single `/` navigates inside the app.
- `{name}` without a URL renders as text; a `{name}` with no variable stays literal.

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/welcome-message` | Returns `{body, variables}`; with no message, `{body: null, variables: []}` | Public |
| `PUT` | `api/settings/welcome-message` | Validates, stores and returns the fresh read | `auth` + `MANAGE_SETTINGS` |

The `PUT` answers `403` without permission and `422` with per-field errors. The body is `null` or a
string of up to 5000 characters; up to 20 variables.

## Settings

| Group | Key | Type | Default | Read in |
|---|---|---|---|---|
| `welcome-message` | `welcome_message` | `{body: ?string, variables: [{name, url}]}` | `null` | `WelcomeMessageSettingGroup::read()`; `Setting` with a null `organization_id` |

A write sanitizes the body with `RichTextSanitizer` and normalizes the variables with
`VariableList::normalize()`; a body with no readable text is stored as `null`.

## Permissions

| Rule | Where | Effect |
|---|---|---|
| Settings tab | `resources/assets/js/features/welcome-message/register.ts:15` | Added only when `currentUserCan.manageSettings()` |
| `MANAGE_SETTINGS` on the `PUT` | `app/Features/WelcomeMessage/Http/Controllers/UpdateWelcomeMessageController.php:24` | `403` without permission |
| `auth` on the write route | `app/Features/WelcomeMessage/routes/api.php:9` | `401` without a session |
| Public read | `app/Features/WelcomeMessage/routes/api.php:7` | The login reads it without a session |
| Anonymous session | `app/Features/Auth/Http/Middleware/RestrictAnonymousSession.php:15-19` | `api/settings*` is denied on read; the public route does not match |

## Data model

No migration: it uses the `settings` table with the key `welcome_message`.

| Part | Rule |
|---|---|
| `body` | `nullable`, string, maximum 5000; sanitized on read and on write |
| `variables` | Array of up to 20; each with a required `name` and a nullable `url` |
| `variables.*.name` | Maximum 50, `^[A-Za-z0-9_-]+$`, no duplicates |
| `variables.*.url` | Maximum 2048; `SafeLinkUrl` accepts an absolute `http(s)` URL or an internal path with a single `/` |

`SafeLinkUrl` rejects dangerous schemes, protocol-relative paths (`//`), embedded credentials,
backslashes and control characters. The message belongs to the installation, not to an organization or
language.

## UI surface

| Piece | Path | Notes |
|---|---|---|
| Registration | `resources/assets/js/features/welcome-message/register.ts:12,14-28` | Banner in `login.banner`; `welcome-message` tab |
| Banner | `resources/assets/js/features/welcome-message/components/WelcomeMessage.vue` | `role="note"`, `aria-label`, `max-w-[288px]`; renders nothing when the body is empty |
| Settings | `resources/assets/js/features/welcome-message/components/WelcomeMessageSettingGroup.vue` | Text area, variables, reference and save |
| Renderer | `resources/assets/js/features/welcome-message/utils/renderWelcomeMessage.ts` | DOMPurify, text nodes and normalized anchors |
| Login | `resources/assets/js/components/auth/Auth.vue:17` | Banner before the forms; two columns with `login.side` |
| New password | `resources/assets/js/components/auth/ResetPasswordForm.vue:4` | Keeps the banner |

Form labels and the toast are central `settings.*` keys; the module brings only
`welcomeMessage.help`, `welcomeMessage.errors.load` and `welcomeMessage.errors.save`.

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| `welcomeMessage.*` | 8 | `en`/`es` complete | Only 3 are read; the other 5 are dead |
| Reused `settings.*` | 14 | `en`/`es` complete | Titles, labels, help, reference and toast |
| Reused `ui.buttons.*` | 2 | `en`/`es` complete | `save` and `retry` |
| `welcome-message::welcome_message.*` | 5 | `en`/`es` complete | Messages for `SafeLinkUrl` and duplicate names |

## Tests

| File | Methods |
|---|---|
| `tests/Feature/WelcomeMessage/WelcomeMessageTest.php` | 6 |
| **Backend total** | **6** |

| File | Methods |
|---|---|
| `resources/assets/js/features/welcome-message/utils/renderWelcomeMessage.spec.ts` | 8 |
| `resources/assets/js/features/welcome-message/components/WelcomeMessage.spec.ts` | 6 |
| `resources/assets/js/features/welcome-message/components/WelcomeMessageSettingGroup.spec.ts` | 5 |
| `resources/assets/js/features/welcome-message/locales/locales.spec.ts` | 2 |
| **Frontend total** | **21** |

## Known limits

- **Five dead keys.** `welcomeMessage.ariaLabel`, `welcomeMessage.reference`,
  `welcomeMessage.errors.name`, `welcomeMessage.errors.url` and `welcomeMessage.errors.duplicate` exist
  in the catalog but no component reads them. The `aria-label` comes from `settings.welcomeMessage`, the
  reference from `settings.templateVariablesReference`, and field errors from the server
  (`welcome-message::welcome_message.*`).
- **One message only.** No variant per language, organization or role, and no scheduling by date.
- **Plain editor.** The body is typed into a text area; there is no formatting bar, no images and no
  Markdown.
- **No metrics, no dismissal.** A visitor cannot close the message and no read is recorded.
- **The slot is shared.** `AnonymousEscapeBar` (`01c`) also occupies `login.banner`; two components in
  the same slot stack in registration order.
- **URL validation is not repeated on the client.** The renderer sanitizes with DOMPurify against a
  shorter tag list than the server's, but of the URLs it only checks the shape: it accepts `http(s)` or
  an internal path and drops the rest, without checking credentials or control characters as
  `SafeLinkUrl` does.
