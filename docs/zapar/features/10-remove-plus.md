---
description: Remove Plus, hiding Plus prompts, the edition badge, Koel attribution and the sponsorship bar per surface without disabling Plus or changing the license.
---

# 10 — Remove Plus

- **Layer:** `feat/remove-plus` — commit 15 of 18 over `upstream/master`.
- **Depends on:** `01-platform` (UI seams and settings registry), `01e` (forced Plus state) and `01f`
  (publishing does not depend on the license).
- **Status:** delivered.

## What it does

An operator hides the commercial layer of the interface — Plus prompts, the edition badge, Koel
attribution and the sponsorship bar — without disabling Plus or touching the license. Each surface
turns off alone, or all at once with a master switch, and the choice reverts from
**Settings → Server → Commercial layer**. Everything is visible by default: an installation that never
opens the setting behaves like upstream.

## How it works

1. The admin opens **Settings → Server → Commercial layer** and turns on **Commercial layer** for all
   six surfaces, or one of the three specific switches.
2. **Save** sends the four booleans; the server resolves the `ui` map and returns it with the stored
   values, and the client writes it to `commonStore.state.ui`, so surfaces disappear on the same page.
3. With the master on, the three specific switches render checked and disabled.

| State | What you see |
|---|---|
| Master and specifics off | Upstream interface: prompts, attribution and sponsorship bar. |
| Master on | No commercial surface; Plus keeps working. |
| Master off, one specific on | Only that switch's surface is hidden. |
| Saving | Button disabled, toast when done, inline error on failure. |
| No `manage settings` | The tab does not exist and both endpoints answer `403`. |
| Forced Plus (`01e`) | About shows `meta.plusForced` instead of an invented badge or license. |
| Hidden surface | No node renders: no empty container, no focusable element. |

```text
Settings -> Server -> Commercial layer
   |  PUT settings/remove-plus -> RemovePlusSettingGroup::write()
   v
RemovePlusFlagResolver
   |  remove_plus | hide_plus_prompts
   |  hide_attribution | hide_sponsorship_bar
   v
ui map in the initial payload -> commonStore.state.ui
   |  useUiSurfaces().isVisible()   (absent map means visible)
   v
Sidebar.vue           AboutKoelModal.vue
NewReleaseNotification.vue      SupportKoel.vue
```

## HTTP contract

| Method | URI | Action | Authorization |
|---|---|---|---|
| `GET` | `api/settings/remove-plus` | Returns the four booleans and the `ui` map | `manage settings` |
| `PUT` | `api/settings/remove-plus` | Stores the four booleans and returns the resolved state | `manage settings` |

The route file carries no `auth` middleware: the controllers check
`$this->user?->can(Permission::MANAGE_SETTINGS)` on a nullable user, so a guest gets `403` on both
verbs.

## Settings

| Group | Key | Type | Default | Read in |
|---|---|---|---|---|
| `remove-plus` | `remove_plus` | object of four booleans | all `false` | `RemovePlusSettingGroup::read()` and `RemovePlusFlagResolver` |

The four fields are `remove_plus`, `hide_plus_prompts`, `hide_attribution` and
`hide_sponsorship_bar`. All four `false` stores `null`, and the group returns to its default.

## Permissions

| Rule | Where | Effect |
|---|---|---|
| Tab only with `manage settings` | `resources/assets/js/features/remove-plus/register.ts:12` | Without the ability, the tab is not added |
| Settings `GET` | `app/Features/RemovePlus/Http/Controllers/ShowRemovePlusSettingsController.php:23` | `403` without the ability, guests included |
| Settings `PUT` | `app/Features/RemovePlus/Http/Controllers/UpdateRemovePlusSettingsController.php:26` | `403` without the ability, guests included |

No new permission. A user with `manage settings` and no admin role passes.

## Data model

No migration and no table. The group stores one setting with four booleans.

| Surface | Hidden by | Read in |
|---|---|---|
| `plus_upgrade` | `remove_plus` or `hide_plus_prompts` | `Sidebar.vue:144`, `AboutKoelModal.vue:32`, `BtnUpgradeToPlus.vue:3` |
| `plus_edition` | `remove_plus` or `hide_plus_prompts` | `AboutKoelModal.vue:16,21,25` |
| `plus_support` | `remove_plus` or `hide_plus_prompts` | `AboutKoelModal.vue:59` |
| `plus_attribution` | `remove_plus` or `hide_attribution` | `AboutKoelModal.vue:47,57` |
| `plus_release_notice` | `remove_plus` or `hide_attribution` | `NewReleaseNotification.vue:27` |
| `plus_sponsorship_bar` | `remove_plus` or `hide_sponsorship_bar` | `SupportKoel.vue:4,65` |

`UiSurface` has exactly those six cases (`app/Features/Support/Enums/UiSurface.php`). The map ships
only while a switch is on; otherwise `ui` stays empty and `useUiSurfaces().isVisible()` returns `true`.

## UI surface

| Piece | Path | Note |
|---|---|---|
| Registration | `resources/assets/js/features/remove-plus/register.ts` | Adds the server tab |
| Form | `…/components/RemovePlusSettingGroup.vue` | Master, three specifics, save and errors |
| Service | `…/services/removePlusService.ts` | `GET`/`PUT settings/remove-plus` |
| Flag application | `…/utils/applyUiFlags.ts` | Writes `commonStore.state.ui` |
| Release toast | `resources/assets/js/components/ui/system-notices/NewReleaseNotification.vue` | The only central file the layer edits |

The master comes first: while it is on, `isSpecificToggleChecked()` returns `true` for the three and
`:disabled="data.remove_plus"` blocks changes; turning it off restores each stored value.

## i18n

| Namespace | Keys | Parity | Note |
|---|---|---|---|
| `removePlus.*` | 14 | `en`/`es` complete | Includes `errors.load` and `errors.save` |

## Tests

| File | Methods |
|---|---|
| `tests/Feature/RemovePlus/RemovePlusSettingsTest.php` | 15 |

| File | `it` blocks |
|---|---|
| `…/components/RemovePlusSettingGroup.spec.ts` | 5 |
| `…/locales/locales.spec.ts` | 2 |
| `…/register.spec.ts` | 2 |
| `…/utils/applyUiFlags.spec.ts` | 1 |
| **Frontend total** | **10** |

## Known limits

- **The release notice turns off whole.** `plus_release_notice` gates the whole
  `NewReleaseNotification.vue` toast (`shown`, line 27), not a link inside it; the About "new version"
  line is another surface, kept with `shouldNotifyNewVersion`.
- **Attribution depends on branding.** The About author block also needs `!hasCustomBranding`, so a
  custom identity hides it even while `plus_attribution` is visible.
- **The purchase modal keeps its URL.** `useKoelPlus.ts` exposes no `checkoutUrl`, but
  `KoelPlusModal.vue:48` hardcodes the Polar URL; the layer hides the two entry points instead
  (`Sidebar.vue`, `AboutKoelModal.vue`), both under `plus_upgrade`.
- **The initial map arrives empty.** With no switch on, the payload sends an empty `ui`
  (`publishesAnEmptyUiMapWhenNothingIsCustomized`); absence reads as visible.
- **Forced Plus is not a license.** `isForced` comes from `koel_plus.forced`; About then skips the
  badge and license line and shows `meta.plusForced` only while `plus_edition` is visible.
- **Interface only.** No license, role, ability, content visibility or user data changes.
- **No per-user state.** The installation owns the setting.
