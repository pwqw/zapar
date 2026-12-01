/**
 * Contract for a frontend feature module.
 *
 * A feature ships `resources/assets/js/features/<slug>/register.ts` exporting a
 * `register` function. `registerHooks()` discovers and runs every module once,
 * synchronously, before the Vue app and router are created, so route, screen and
 * settings-tab registrations are in place when the app reads them.
 *
 * A feature never edits `registerHooks.ts`, `router.ts`, `MainContent.vue` or
 * `SettingsScreen.vue` to wire itself up.
 */
export type FeatureModule = {
  register: () => void
}
