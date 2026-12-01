import type { Component } from 'vue'

export const Action = {
  APPLICATION_CREATED: 'application-created',
  QUEUE_ENDED: 'queue-ended',
} as const

export const Filter = {
  ROUTES: 'routes',
  SCREENS: 'screens',
  LIBRARY_SIDEBAR_ITEMS: 'library-sidebar-items',
  MANAGE_SIDEBAR_ITEMS: 'manage-sidebar-items',
  SLOT: 'slot',
  PROFILE_MENU_ITEMS: 'profile-menu-items',
  PROFILE_INTEGRATIONS: 'profile-integrations',
  ACCOUNT_SETTINGS_TABS: 'account-settings-tabs',
  SERVER_SETTINGS_TABS: 'server-settings-tabs',
  LAYOUTS: 'layouts',
  SETTINGS_SERVICES: 'settings-services',
  SETTINGS_SECTION_GROUPS: 'settings-section-groups',
  POLICIES: 'policies',
  SELECTED_UPLOADS: 'selected-uploads',
  PLAYABLE_CONTEXT_MENU_SECTIONS: 'playable-context-menu-sections',
  PLAYABLE_CAN_BE_SHARED: 'playable-can-be-shared',
  SHAREABLE_URL: 'shareable-url',
  FORGOT_PASSWORD_URL: 'forgot-password-url',
  PREFERENCE_ROWS: 'preference-rows',
  HOME_BLOCKS: 'home-blocks',
  ENCYCLOPEDIA_INFO: 'encyclopedia-info',
} as const

export type ActionName = (typeof Action)[keyof typeof Action]
export type FilterName = (typeof Filter)[keyof typeof Filter]

/**
 * Panels a module can put in place of the built-in artist and album information section.
 */
export type EncyclopediaInfoPanels = Partial<Record<'album' | 'artist', Component>>
