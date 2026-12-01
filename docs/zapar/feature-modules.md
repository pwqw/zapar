---
description: The contract for a Zapar feature module - layout, discovery, boot order, abilities, settings, i18n, resource fields, filters, slots, endpoint manifest and the declared-delta rule.
---

# Feature modules

A module is **one product layer**: `app/Features/<Module>/` on the backend,
`resources/assets/js/features/<slug>/` on the frontend, its page and, when it declares critical
endpoints, `app/Features/<Module>/guard/endpoints.json`. The platform discovers the provider and the
entry point, so you never edit a central; a new module is a layer at the end of the stack.

Not every layer is a backend module. ACL, consent, anonymous sessions, Google SSO, forced Plus,
verified publishing, streaming and login cover spread across `app/Policies`, `app/Enums/Acl`,
`app/Services`, `bootstrap/providers.php`, `app/Features/Auth/` and `js/features/`; branding and
share metadata have a module and also touch the platform. `Auth` is completed in layers 2 to 4.

## 1. Layout

### 1.1 Backend

```text
app/Features/
+-- MySongs/
    +-- FeatureServiceProvider.php  required, concrete
    +-- routes/{api,web}.php      optional; api under /api, web unprefixed
    +-- database/migrations/      optional, loaded by the platform provider
    +-- resources/views/          optional, view namespace `<slug>::`
    +-- resources/lang/           optional, translation namespace `<slug>::`
    +-- Settings/                 optional, one class per SettingGroup
    +-- Http/{Controllers,Requests}/  optional
    +-- Services/, Repositories/  optional
    +-- Console/, Listeners/, Models/, Enums/, Values/  optional
    +-- guard/endpoints.json      optional, the module's critical endpoints
```

`FeatureServiceProvider.php` is the only mandatory file, concrete and extending
`App\Features\Support\FeatureServiceProvider`; a module without routes or views is valid.

### 1.2 Frontend

```text
resources/assets/js/features/
+-- my-songs/
    +-- register.ts               required, exports `register(): void`
    +-- types.d.ts                optional, global type augmentation
    +-- locales/{en,es}.json      optional, merged into the runtime catalog
    +-- components/               optional
    +-- composables/, services/, utils/  optional
    +-- *.spec.ts                 optional, colocated tests
```

The directory sits directly under `js/features/`: discovery does not recurse. Paths below are
relative to `resources/assets/js/`.

### 1.3 Slugs

The slug is derived: `Str::kebab(class_basename(<provider namespace>))` turns
`App\Features\MySongs` into `my-songs`, and the frontend directory matches. `slug()` is public and
non-final; Welcome Message and Remove Plus override it.

## 2. Discovery and boot order

| Side | Mechanism | File |
|---|---|---|
| Backend | `glob(app/Features/*/FeatureServiceProvider.php)`, abstract classes filtered by reflection and the concrete providers appended to the framework's list | `bootstrap/providers.php` |
| Frontend | `import.meta.glob('@/features/*/register.ts', { eager: true })`, keys sorted and `register()` once per module | `resources/assets/js/registerHooks.ts` |
| Frontend | `registerHooks()` runs synchronously **before** `createApp()` and before the `Router` is built | `resources/assets/js/app.ts` |

Registration runs before the app exists, so composition roots already see the routes, screens and
tabs a module registers.

`App\Features\Support\FeatureServiceProvider::boot()` is `final`; it runs this sequence, then the
hook:

| Step | What it registers | Source |
|---|---|---|
| 1 | Migrations | `<module>/database/migrations` |
| 2 | View namespace | `<module>/resources/views` as `<slug>::` |
| 3 | Translation namespace | `<module>/resources/lang` as `<slug>::` |
| 4 | Routes | `routes/api.php` under `api` + `api` middleware; `routes/web.php` under `web` |
| 5 | Abilities | each `abilities()` callback, installed behind `Gate::before` |
| 6 | Setting groups | each `SettingGroup` from `settingGroups()` |
| 7 | CSP directives | each directive/source pair from `cspDirectives()` |
| 8 | `bootFeature()` | the module's own boot logic |

Override `bootFeature()`, `settingGroups()`, `abilities()`, `cspDirectives()` or `slug()`, never
`boot()`.

## 3. Contracts

### 3.1 Abilities

`abilities()` returns `['manageEncyclopedia' => fn (User $user, Artist|Album $entity) => ...]`.
`AbilityRegistry` installs them behind `Gate::before`: `true` grants, `false` denies, `null` defers,
as does any unknown ability. The Admin grant stays in `Gate::after`; a module never adds a method to
`app/Policies/*`.

### 3.2 Settings

Implement `key()`, `rules()`, `read()` and `write(array $payload)`, and return the group from
`settingGroups()`. `SettingService::settingGroup($key)` and `updateSettingGroup($key, $payload)`
validate against `rules()` and delegate to `write()`. The tab registers through
`SERVER_SETTINGS_TABS`, gated on `usePolicies().currentUserCan.manageSettings()`.

### 3.3 i18n

| Type | Path | Use |
|---|---|---|
| PHP strings | `app/Features/<Module>/resources/lang/<locale>/*.php` | `__('auth::anonymous.user_name')` |
| Frontend strings | `js/features/<slug>/locales/<locale>.json` | `$t('mySongs.title')` after the deep merge |

Catalogs merge into the shared one at boot with `deepMerge`, prefixed by module namespace
(`welcomeMessage.*`); a collision silently overwrites the shared string. Only `en` and `es` are
assembled, so `fr.json` is ignored until the platform learns the locale. `resources/lang/` is a
closed central prefix.

### 3.4 Resource fields

`ResourceFieldRegistry` adds a field to a shared resource without editing it: in `bootFeature()`,
call `app(ResourceFieldRegistry::class)->register(AlbumResource::class, 'my_field', $resolver)`. The
resolver gets the model and the requesting user. `AlbumResource` and `ArtistResource` expand
`featureFields()`, which applies `ProvidesFeatureFields`. The field stays out of embeds unless the
registration passes `inEmbeds: true`.

### 3.5 Routes and CSP

- Routes mount with prefix and middleware, not authorization; an endpoint that needs a user
  declares `Route::middleware('auth')->group(...)`.
- Routes use literal single-quoted paths: guards read the path as a string, so one built from a
  variable or constant is invisible to them. The routes guard follows `Route::group(['prefix' =>
  ...])` and `->prefix(...)`; the endpoints guard does not.
- With the route cache built, module route files are not re-read; `php artisan route:cache` rebuilds
  it from the registered routes.
- CSP directives come from `cspDirectives(CspDirectiveRegistry $registry)`. `ContentSecurityPolicy`
  is opt-in through `CSP_ENABLED`; a new inline `<script>` must render `{!! $cspNonceAttribute !!}`.

## 4. Frontend filters

A module registers a callback against a named filter; the value passes through callbacks in priority
order (default `10`), each returning the next value. Example:
`addFilter<Route[]>(Filter.ROUTES, routes => [...routes, mySongsRoute])`.

| Filter | Value | Applied in |
|---|---|---|
| `ROUTES` | `Route[]` | `router.ts` |
| `SCREENS` | `Partial<Record<ScreenName, Component>>` | `components/layout/main-wrapper/MainContent.vue` |
| `LIBRARY_SIDEBAR_ITEMS` | `LibrarySidebarItem[]` | `components/layout/main-wrapper/sidebar/SidebarYourLibrarySection.vue` |
| `MANAGE_SIDEBAR_ITEMS` | `ManageSidebarItem[]` | `components/layout/main-wrapper/sidebar/SidebarManageSection.vue` |
| `SLOT` | `Component[]` | `composables/useHookSlot.ts` |
| `PROFILE_MENU_ITEMS` | `ContextMenuAction[]` | `components/layout/main-wrapper/side-sheet/ProfileDropdown.vue` |
| `PROFILE_INTEGRATIONS` | `ProfileIntegration[]` | `components/profile-preferences/Integrations.vue` |
| `ACCOUNT_SETTINGS_TABS` | `ProfileTab[]` | `components/screens/SettingsScreen.vue` |
| `SERVER_SETTINGS_TABS` | `SettingsTab[]` | `components/screens/SettingsScreen.vue` |
| `LAYOUTS` | `Record<string, Component>` | `App.vue` |
| `SETTINGS_SERVICES` | `SettingsService[]` | `components/screens/settings/ServicesSettingGroup.vue` |
| `SETTINGS_SECTION_GROUPS` | `SettingsSectionGroup[]` | `components/screens/SettingsScreen.vue` |
| `POLICIES` | the `currentUserCan` object | `composables/usePolicies.ts` |
| `SELECTED_UPLOADS` | `UploadFile[]` | `composables/useUpload.ts` |
| `PLAYABLE_CONTEXT_MENU_SECTIONS` | `PlayableContextMenuSection[]` | `components/playable/PlayableContextMenu.vue` |
| `PLAYABLE_CAN_BE_SHARED` | `boolean` | `components/playable/context-menu/ShareItems.vue` |
| `SHAREABLE_URL` | `string` | `components/playable/context-menu/ShareItems.vue` |
| `FORGOT_PASSWORD_URL` | `string \| null` | `components/auth/CredentialsLoginForm.vue` |
| `PREFERENCE_ROWS` | `PreferenceRow[]` | `components/profile-preferences/PreferencesForm.vue` |
| `HOME_BLOCKS` | `HomeBlock[]` | `components/screens/HomeScreen.vue` |
| `ENCYCLOPEDIA_INFO` | `EncyclopediaInfoPanels` | `components/album/AlbumInfo.vue`, `components/artist/ArtistInfo.vue` |

`PLAYABLE_CAN_BE_SHARED` and `SHAREABLE_URL` are the sharing seam: a shareable resource's native
menu asks the first before offering Share and passes the URL through the second; a non-public
resource is blocked with `false`, and the URL filter rewrites only cases that need another canonical
form.

`ENCYCLOPEDIA_INFO` replaces instead of adding: a module panel for `album` or `artist` replaces the
native body, which stops requesting data. A new filter is a platform change: declare it in
`config/hooks.ts` and add the consumer in the same base layer, before a module uses it.

## 5. Hook slots

`addToHookSlot(name, component, priority?)` adds a component to a named slot a template renders.
Names: `app.top`, `sidebar.footer`, `screen.header`, `accept-invitation-form.footer`,
`about.version.footer`, `footer.bar`, `login.banner`, `login.side`, `login-form.footer`,
`profile-tab.footer`, `resource.context-menu`, `resource.detail.actions`.

`app.top` is rendered by `App.vue` and used by consent, anonymous sessions, streaming and promo
banners; `login-form.footer` by `components/auth/LoginMethods.vue`, for the anonymous-session button.
The name must be in `HookSlotNames` (`types.d.ts`) to typecheck: a new slot is a platform change.

## 6. Endpoint manifest

Declare the endpoints the module cannot lose in `app/Features/<Module>/guard/endpoints.json`:

```json
[
  { "method": "GET", "path": "my-songs", "owner": "my-songs" },
  { "method": "GET", "path": "my-songs/summary", "owner": "my-songs" },
  { "method": "GET", "path": "my-songs/queue", "owner": "my-songs" }
]
```

My Songs declares those three; platform endpoints no module owns live in
`scripts/guards/baselines/critical-endpoints.json`. The guard fails on a declared endpoint with no
backend route.

## 7. Where each thing lives

| Area | Path |
|---|---|
| Provider | `app/Features/<Module>/FeatureServiceProvider.php` |
| Routes | `app/Features/<Module>/routes/{api,web}.php` |
| Migrations | `app/Features/<Module>/database/migrations/` |
| Settings | `app/Features/<Module>/Settings/` |
| Views and PHP translations | `app/Features/<Module>/resources/{views,lang}/` |
| Critical endpoints | `app/Features/<Module>/guard/endpoints.json` |
| Backend tests | `tests/{Feature,Unit}/<Module>/` |
| The whole frontend | `resources/assets/js/features/<slug>/` |
| The module page | `docs/zapar/features/` |

`tests/` is the platform's: module PHP tests go under `tests/{Feature,Unit}/<Module>/`; moving them
to `app/Features/<Module>/tests/` needs a PHPUnit testsuite entry, a platform change.

A module may touch centrals; the exact list is `CENTRAL_FILES` and `CENTRAL_PREFIXES` in
`scripts/guards/feature-purity-guard.mjs`, and the map by area is in [`mapping.md`](mapping.md) §5.
The rule is the **declared delta**: the layer lists each central and its reason on its page, plus the
later consumer if any. A behavior change may touch `User`, a policy or a catalog; it may not stay
undeclared. The generated record is in [`layers.json`](layers.json) and
[`layers.upstream.json`](layers.upstream.json); this page gives the rule, not the delta.

## 8. Guards

The five Node guards read the tree and Git, with no PHP dependencies:

```bash
node scripts/guards/routes-baseline-guard.mjs  # route surface unchanged
node scripts/guards/endpoints-contract.mjs     # every call has a route
node scripts/guards/migration-risk-guard.mjs   # no undeclared risky up()
node scripts/guards/feature-purity-guard.mjs   # legacy branch audit
node scripts/guards/agentic-docs-guard.mjs     # references resolve
pnpm run guard:all                             # all five guards
```

The migration guard scans `database/migrations/` **and** `app/Features/*/database/migrations/`. The
purity guard audits the numbered v2 branches left in `refs/heads` (except `01a`-`01e`) against
`--base`, not the stack anchors, so it is not a layer metric: review a layer with
`git diff <anchor>~1..<anchor>`. See [`testing.md`](testing.md).
