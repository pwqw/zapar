import type { Component } from 'vue'

import { FileTextIcon } from 'lucide-vue-next'
import { Filter } from '@/config/hooks'
import { addFilter } from '@/hooks'
import { i18n } from '@/i18n'
import { usePolicies } from '@/composables/usePolicies'
import type { Route } from '@/router'
import type { SettingsTab } from '@/components/screens/SettingsScreen.vue'

import DocumentScreen from '@/features/embedded-pages/components/DocumentScreen.vue'
import EmbeddedPageLayout from '@/features/embedded-pages/components/EmbeddedPageLayout.vue'
import EmbeddedPagesSettingGroup from '@/features/embedded-pages/components/EmbeddedPagesSettingGroup.vue'

export const register = () => {
  addFilter<SettingsTab[]>(Filter.SERVER_SETTINGS_TABS, tabs => {
    if (!usePolicies().currentUserCan.manageSettings()) {
      return tabs
    }

    return [
      ...tabs,
      {
        id: 'embedded-pages',
        label: i18n.global.t('embeddedPages.tab'),
        icon: FileTextIcon,
        component: EmbeddedPagesSettingGroup,
      },
    ]
  })

  addFilter<Route[]>(Filter.ROUTES, routes => [
    ...routes,
    {
      name: 'document',
      path: '/document/:slug',
      screen: 'document',
      meta: { public: true, layout: 'embedded-page' },
    },
  ])

  addFilter<Partial<Record<ScreenName, Component>>>(Filter.SCREENS, screens => ({
    ...screens,
    document: DocumentScreen,
  }))

  addFilter<Record<string, Component>>(Filter.LAYOUTS, layouts => ({
    ...layouts,
    'embedded-page': EmbeddedPageLayout,
  }))
}
