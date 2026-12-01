import type { Component } from 'vue'
import { faCloudArrowUp } from '@fortawesome/free-solid-svg-icons'
import { addFilter } from '@/hooks'
import { Filter } from '@/config/hooks'
import { i18n } from '@/i18n'
import type { Route } from '@/router'
import type { LibrarySidebarItem } from '@/components/layout/main-wrapper/sidebar/SidebarYourLibrarySection.vue'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

import MySongsScreen from './components/MySongsScreen.vue'

const { isAnonymous } = useAnonymousSession()

const mySongsRoute: Route = {
  name: 'my-songs',
  path: '/my-songs',
  screen: 'MySongs',
  title: i18n.global.t('mySongs.title'),
  meta: {
    guard: () => !isAnonymous.value,
  },
}

const mySongsLibraryItem: LibrarySidebarItem = {
  labelKey: 'mySongs.title',
  icon: faCloudArrowUp,
  route: 'my-songs',
  screens: ['MySongs'],
}

let isRegistered = false

export const register = () => {
  if (isRegistered) {
    return
  }

  isRegistered = true

  addFilter<Route[]>(Filter.ROUTES, routes => [...routes, mySongsRoute])
  addFilter<Partial<Record<ScreenName, Component>>>(Filter.SCREENS, screens => ({
    ...screens,
    MySongs: MySongsScreen,
  }))
  addFilter<LibrarySidebarItem[]>(Filter.LIBRARY_SIDEBAR_ITEMS, items =>
    isAnonymous.value ? items : [...items, mySongsLibraryItem],
  )
}
