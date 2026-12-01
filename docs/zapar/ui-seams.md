---
description: The seams a module uses to add banners, hide commercial surfaces, add share actions, cover the login and declare a playable-list context, with the backend and frontend contract behind each.
---

# UI seams: flags, slots, regions and resource hooks

A feature module changes central UI without editing it: it registers from its own
`FeatureServiceProvider` and frontend entry point, never editing a component, store or config file.
Five seams in the base layer carry the call: a **visibility flag registry** published in the initial
payload, **hook slots**, an **exclusive footer region**, **resource sharing filters** with two
resource slots, and a **playable-list context type**. The module registers, the shell asks.

```text
module                              shell
  |                                |
  | register(UiSurface, false)     |
  +--------------------------------> UiFlagRegistry
  |                                |  'ui' in the initial payload
                                     v
                                     isVisible() at render
  |
  | addToHookSlot(name, component) |
  +--------------------------------> Filter.SLOT
                                     v
                                     HookSlot -> module component
  |
  | claim(FOOTER_BAR)              |
  +--------------------------------> useUiRegions
                                     v
                                     SupportKoel steps aside
```

| Seam | Type | Where | Consumer |
|---|---|---|---|
| `plus_*` visibility flags | Backend registry published as `ui` | `UiFlagRegistry`, `FetchInitialDataController`, `useUiSurfaces` | `10`; the shell components that render each surface |
| `app.top` | Hook slot | `App.vue:19` | `01b`, `01c`, `03`, `09` |
| `about.version.footer` | Hook slot | `AboutKoelModal.vue:39` | `09` |
| `footer.bar` | Hook slot | `SupportKoel.vue:2` | `09` |
| `FOOTER_BAR` | Exclusive region | `useUiRegions`, `SupportKoel.vue` | `09`; `SupportKoel` steps aside |
| `login.banner` | Hook slot | `Auth.vue:17`, `ResetPasswordForm.vue:4` | `01c`, `04` |
| `login-form.footer` | Hook slot | `LoginMethods.vue:4` | `01c` |
| `login.side` | Hook slot | `Auth.vue:11` | `12` |
| `resource.context-menu` | Hook slot | album, artist, playlist, podcast, radio and genre context menus | `11` |
| `resource.detail.actions` | Hook slot | album, artist, playlist, podcast, episode, genre, radio and document screens | `11` |
| `RESOURCE_CAN_BE_SHARED` | Backend filter | `app/Hooks/Filter.php:12`, `ShareMetadataResolver::canBeShared()` | `11`; the 7 default types |
| `PLAYABLE_CAN_BE_SHARED` | Frontend filter | `config/hooks.ts:24` | `ShareItems.vue:49`, `LegacyLinkWarning.vue:35` |
| `SHAREABLE_URL` | Frontend filter | `config/hooks.ts:25` | `ShareItems.vue:55`, registered by `11` |
| `PlayableListContext.type` | Central type, not a slot | `resources/assets/js/types.d.ts:844-861` | `07` (`MySongs`) |

## No-op by default

Without a consumer and without an override, the UI is identical to upstream:

- every new `v-if` is `true`: `isVisible()` falls back to `true` for a surface the payload omits;
- `<HookSlot>` loops over an empty list, so a slot with nothing registered renders no node;
- `commonStore.state.ui` starts as `{}`; the payload carries only explicit overrides;
- the footer region is unclaimed, so `SupportKoel` keeps its upstream bar;
- `RESOURCE_CAN_BE_SHARED` has no listeners; `ShareMetadataResolver` keeps its default types;
- `PLAYABLE_CAN_BE_SHARED` means "an episode, or a public song"; `SHAREABLE_URL` is the store's shareable URL;
- `PlayableListContext.type` gains `MySongs`; runtime behavior does not change.

Reloading restores the defaults: the flags are overrides, not persisted settings.

## Visibility flags

All six surfaces are visible by default. A module hides one by registering it with `false`.

| Key | Default | What it hides | Consumed in |
|---|---|---|---|
| `plus_upgrade` | `true` | Purchase/upgrade calls to action | `BtnUpgradeToPlus.vue:3`, `Sidebar.vue:144`, `AboutKoelModal.vue:32` |
| `plus_edition` | `true` | The edition/license label, including `forced-plus-note` | `AboutKoelModal.vue:16,21,25` |
| `plus_attribution` | `true` | The author credit ("Made with …", author, contributors) | `AboutKoelModal.vue:47,57` |
| `plus_support` | `true` | Sponsors and "support development" | `AboutKoelModal.vue:59` |
| `plus_sponsorship_bar` | `true` | The `SupportKoel` sponsorship bar | `SupportKoel.vue:4` |
| `plus_release_notice` | `true` | The new-version notice and its release link | `NewReleaseNotification.vue:27` |

`plus_upgrade` gates the three entry points **outside** the modal; `KoelPlusModal.vue` has no gate and
renders the Polar purchase button (`KoelPlusModal.vue:48`) without checking a flag.
`plus_release_notice` is read when the toast is created: turning it off suppresses later notices,
and one already on screen stays until dismissed.

### Backend contract

- `App\Features\Support\Enums\UiSurface` — a `string` enum of the six keys, `UPPER_SNAKE` (`app/Features/Support/Enums/UiSurface.php:5-13`).
- `App\Features\Support\UiFlagRegistry` — `register(UiSurface $surface, bool $visible): void`, `isVisible(UiSurface $surface): bool` (`?? true`), `all(): array<string, bool>`.
- `AppServiceProvider` registers the singleton next to `AbilityRegistry` and `ResourceFieldRegistry` (`app/Providers/AppServiceProvider.php:136-138`).
- `FetchInitialDataController` adds `'ui' => (object) $uiFlagRegistry->all()` to the initial payload (`app/Http/Controllers/API/FetchInitialDataController.php:116`), so an empty registry serializes as `{}` rather than `[]`.

`all()` returns only explicit overrides, never the default, so the payload stays sparse and the
frontend fallback is the single definition of "visible". Register from `bootFeature()`, or from
`Filter::INITIAL_DATA_FETCHED` when the flags come from settings; remove-Plus reads its settings and
publishes all six (`app/Features/RemovePlus/FeatureServiceProvider.php:26-42`).

### Frontend contract

`resources/assets/js/config/uiSurfaces.ts` mirrors the enum with `UiSurface` as a `const` object and
exports `UiSurfaceName`:

```ts
export const UiSurface = {
  PLUS_UPGRADE: 'plus_upgrade',
  PLUS_EDITION: 'plus_edition',
  PLUS_ATTRIBUTION: 'plus_attribution',
  PLUS_SUPPORT: 'plus_support',
  PLUS_SPONSORSHIP_BAR: 'plus_sponsorship_bar',
  PLUS_RELEASE_NOTICE: 'plus_release_notice',
} as const
```

`resources/assets/js/composables/useUiSurfaces.ts` exposes
`useUiSurfaces(): { isVisible(surface) }`, which reads `commonStore.state.ui[surface] ?? true`
(`useUiSurfaces.ts:6`). The read is reactive through `commonStore.state`: evaluate `isVisible()` in a
template or computed, never once at setup.

`commonStore` accepts `ui: Record<string, boolean>`, default `{}`
(`resources/assets/js/stores/commonStore.ts:55`). Saving settings updates the store so the UI reacts
without a reload:

```ts
commonStore.state.ui.plus_upgrade = false
```

## Hook slots

| Slot | Rendered in | Context | Default |
|---|---|---|---|
| `app.top` | `App.vue`, above the main wrapper | `{}` | No node |
| `about.version.footer` | `AboutKoelModal.vue`, between the version block and the new-version notice | `{ version: string }` | No node |
| `footer.bar` | Inside `SupportKoel.vue`, in the same position as the sponsorship bar | `{}` | No node |
| `login.banner` | `Auth.vue` (login), above the second factor (`TwoFactorChallengeForm`, also inside `Auth.vue`), and `ResetPasswordForm.vue` (password recovery) | `{}` | No node |
| `login-form.footer` | `LoginMethods.vue`, below the credential and SSO buttons | `{}` | No node |
| `login.side` | `Auth.vue` (login), in a left column on desktop; the form moves to the right. Stacked on mobile | `{}` | No node, native single-column card |
| `resource.context-menu` | `AlbumContextMenu.vue:35`, `ArtistContextMenu.vue:23`, `PlaylistContextMenu.vue:15`, `PodcastContextMenu.vue:15`, `RadioStationContextMenu.vue:11`, `GenreContextMenu.vue:6` | `{ resource, resourceType }` | No node |
| `resource.detail.actions` | `AlbumScreen.vue:40`, `ArtistScreen.vue:34`, `PlaylistScreen.vue:32`, `PodcastScreen.vue:50`, `EpisodeScreen.vue:55`, `GenreScreen.vue:22`, `features/share-metadata/components/RadioStationScreen.vue:37`, `features/embedded-pages/components/DocumentScreen.vue:29` | `{ resource, resourceType }` | No node |

The radio and document hosts live in the `share-metadata` and `embedded-pages` modules, not in
`components/`; the slot is mounted in both.

`app.top` carries the consent dialog (`01b`), the anonymous banner and auth screen (`01c`), the
streaming bar (`03`) and the promo runtime (`09`); `login-form.footer` carries the anonymous sign-in
action (`01c`). `login.banner` serves `01c` and `04`; `login.side` is the platform seam for `12`, and
its two-column layout applies only while a module registers a component.

The resource slots are additive: the host keeps its items and order, and a registered component
renders a native `MenuItem` or control that matches its host. The seam supplies no styles and no
floating button. The context object is:

```ts
{
  resource: Album | Artist | Playlist | Podcast | RadioStation | Genre | Episode | { id: string; title: string }
  resourceType: 'album' | 'artist' | 'playlist' | 'podcast' | 'radio-station' | 'genre' | 'episode' | 'document'
}
```

Playables keep their own `PlayableContextMenu`; the resource slots do not replace it. The
share-metadata layer registers `ShareResourceMenuItem` in `resource.context-menu` and
`ShareResourceAction` in `resource.detail.actions`
(`resources/assets/js/features/share-metadata/register.ts:73-74`), so Compartir appears in both
surfaces for every shareable type.

### Registration

`<HookSlot>` renders a slot, `useHookSlot` resolves it, and
`addToHookSlot(name, component, priority?)` registers one; the names live in `HookSlotNames`
(`resources/assets/js/types.d.ts:775-788`). `config/hooks.ts` holds no per-slot list:
`addToHookSlot` registers a callback on the generic `Filter.SLOT` filter and matches the name, so a
new slot needs only its `HookSlotNames` entry.

```ts
import { addToHookSlot } from '@/hooks'
import PromoBanner from '@/features/promo-banners/PromoBanner.vue'

addToHookSlot('footer.bar', PromoBanner)
```

A resource component receives `resource` and `resourceType` and renders no node when it has nothing
to offer, so an unavailable resource leaves the host untouched:

```ts
import { addToHookSlot } from '@/hooks'
import ShareResourceMenuItem from '@/features/share-metadata/components/ShareResourceMenuItem.vue'

addToHookSlot('resource.context-menu', ShareResourceMenuItem)
```

### The footer region

`resources/assets/js/composables/useUiRegions.ts` arbitrates the single footer bar:

```ts
export const UiRegion = {
  FOOTER_BAR: 'footer_bar',
} as const
```

`useUiRegions()` returns `isClaimed(region)`, `claim(region): () => void` and `release(region)`
(`useUiRegions.ts:21-43`). `claim()` increments a ref count and returns an idempotent release;
`release()` decrements, floored at zero.

`09` mounts its bar in `footer.bar` and claims `FOOTER_BAR` while a banner is active. When the
region is claimed, `SupportKoel` renders `<HookSlot name="footer.bar" />` and drops its own bar;
otherwise it renders the upstream bar, subject to `plus_sponsorship_bar`. With no claim, component
or flag it renders no node, so nothing leaves a gap.

```ts
import { onBeforeUnmount } from 'vue'
import { UiRegion, useUiRegions } from '@/composables/useUiRegions'

const { claim } = useUiRegions()

let releaseFooterBar: (() => void) | null = null

const syncFooterBarClaim = (hasActiveBanner: boolean) => {
  releaseFooterBar?.()
  releaseFooterBar = hasActiveBanner ? claim(UiRegion.FOOTER_BAR) : null
}

onBeforeUnmount(() => releaseFooterBar?.())
```

Hold the release function and call it on unmount and when the banner stops being active. The closure
is idempotent; `release()` is not, so two calls decrement twice.

## Resource sharing filter

`App\Hooks\Filter::RESOURCE_CAN_BE_SHARED` decides which resource types get real metadata. The
constant is in `app/Hooks/Filter.php:12`; the consumer is `ShareMetadataResolver::canBeShared()` in
`app/Features/ShareMetadata/Seo/ShareMetadataResolver.php:50`.

The default types are `song`, `album`, `artist`, `podcast`, `episode`, `radio-station` and
`document` (`ShareMetadataResolver.php:18-26`). Playlist is parsed by `ResourcePath` but takes the
generic path by design. A module adds a type without editing the resolver:

```php
use App\Features\ShareMetadata\Seo\ResourceType;
use App\Hooks\Filter;

add_filter(Filter::RESOURCE_CAN_BE_SHARED, static function (array $types): array {
    return [...$types, ResourceType::PLAYLIST];
});
```

With no listener the defaults hold. The filter affects **metadata only**, so a type added here still
needs a component in `resource.context-menu` or `resource.detail.actions` to show Compartir.

Two frontend filters complete the playable side. `PLAYABLE_CAN_BE_SHARED` decides whether "copy URL"
appears (`ShareItems.vue:49`; the legacy-link warning reads it at `LegacyLinkWarning.vue:35`).
`SHAREABLE_URL` rewrites the copied URL; `11` points an episode at `/episodes/<id>`
(`resources/assets/js/features/share-metadata/register.ts:65`). Both default to no-op, so a playable
keeps the store's URL and its own visibility rule.

## Playable list context

`PlayableListContext` in `resources/assets/js/types.d.ts:844-861` describes what a `PlayableList`
represents. The `type` union includes `MySongs`, so a screen declares its context without a new slot:

```ts
interface PlayableListContext {
  entity?: Playlist | Album | Artist | Genre
  type?: Extract<
    ScreenName,
    | 'Home'
    | 'Songs'
    | 'Album'
    | 'Artist'
    | 'Playlist'
    | 'Favorites'
    | 'RecentlyPlayed'
    | 'Queue'
    | 'Genre'
    | 'Search.Playables'
    | 'OfflineSongs'
    | 'MySongs'
  >
}
```

This is **not a hook slot**: no registration, no `addToHookSlot`. `PlayableListContextKey` provides
the type to `usePlayableList` / `PlayableList`. `07` passes an empty context on purpose, because its
`MySongs` queue is custom: the union entry documents the screen without enabling playback against a
queue it does not own.

## Upstream impact

Every central file touched is additive and defaults to upstream behavior:

- `resources/assets/js/types.d.ts` — the `HookSlotNames` entries and the `MySongs` member of `PlayableListContext.type`.
- `resources/assets/js/stores/commonStore.ts` — the `ui` field, default `{}`.
- `resources/assets/js/App.vue` — the `app.top` slot.
- `resources/assets/js/components/meta/AboutKoelModal.vue` — the version footer slot and `v-if` by surface.
- `resources/assets/js/components/meta/SupportKoel.vue` — slot host, region check and sponsorship flag.
- `resources/assets/js/components/auth/Auth.vue` — `login.banner`, `login.side`, `hasSideSlot` and the two-column classes.
- `resources/assets/js/components/auth/LoginMethods.vue` — the `login-form.footer` slot.
- `resources/assets/js/components/layout/main-wrapper/sidebar/Sidebar.vue` — `canUpgradeToPlus` also checks `plus_upgrade` (`Sidebar.vue:144`).
- `resources/assets/js/components/koel-plus/BtnUpgradeToPlus.vue` — the button obeys `plus_upgrade` (`BtnUpgradeToPlus.vue:3`).
- `resources/assets/js/components/koel-plus/KoelPlusModal.vue` — the Polar checkout URL; the modal is not gated.
- `resources/assets/js/components/ui/system-notices/NewReleaseNotification.vue` — the toast is suppressed at creation; `NewReleaseToastContent.vue` renders whatever URL it receives.
- `resources/assets/js/components/album/AlbumContextMenu.vue`, `artist/ArtistContextMenu.vue`, `playlist/PlaylistContextMenu.vue`, `podcast/PodcastContextMenu.vue`, `radio/RadioStationContextMenu.vue`, `genre/GenreContextMenu.vue` — `resource.context-menu`.
- `resources/assets/js/components/screens/AlbumScreen.vue`, `ArtistScreen.vue`, `PlaylistScreen.vue`, `PodcastScreen.vue`, `EpisodeScreen.vue`, `GenreScreen.vue` — `resource.detail.actions`.
- `app/Features/Support/Enums/UiSurface.php`, `app/Features/Support/UiFlagRegistry.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/API/FetchInitialDataController.php`, `app/Hooks/Filter.php`, `app/Features/ShareMetadata/Seo/ShareMetadataResolver.php`.

New files: `resources/assets/js/config/uiSurfaces.ts`, `resources/assets/js/composables/useUiSurfaces.ts`,
`resources/assets/js/composables/useUiRegions.ts`.

`config/hooks.ts` is untouched by the slot names, and nothing changes CSS, tokens, the `App.vue`
layout or the router, so no existing screen, style or route changes shape.

## Nuances

- **The About modal logo stays.** The `img` at the top of `AboutKoelModal.vue` is the application logo from `useBranding()`, which branding replaces with the operator's logo. It is identity, not attribution, so `plus_attribution` does not gate it; that flag covers the `about-author` credit.
- **`plus_edition` also covers `forced-plus-note`.** The note explains why the edition is active, so it is edition text and disappears with the label.
- **The resource slots are additive.** The host keeps its items, separators and order; a registered component only adds a node.
- **`login.side` is presentational.** The cover owns no authentication, consent or SSO; the native login column stays the only path to a session.
- **`MySongs` is a type, not a seam registration.** It is a central type change a feature needed, with no slot, registry or runtime behavior to opt into.

## No-goals

This seam is not a notification center, has no settings screen, ships no banners or banner form and
defines no styles. The four layers own their content; the seams expose where it renders, how it
hides and which resource types the server may share.
