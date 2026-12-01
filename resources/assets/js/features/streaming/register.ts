import type { Component } from 'vue'
import { Filter } from '@/config/hooks'
import { addFilter, addToHookSlot } from '@/hooks'
import { i18n } from '@/i18n'
import type { Route } from '@/router'
import { defineAsyncComponent } from '@/utils/helpers'

import StreamingBar from './components/StreamingBar.vue'

export const register = (): void => {
  addFilter<Route[]>(Filter.ROUTES, routes =>
    routes.map(route =>
      route.name === 'radio-stations.index'
        ? { ...route, screen: 'Streaming.Index', title: i18n.global.t('screens.streamingIndex') }
        : route,
    ),
  )

  addFilter<Partial<Record<ScreenName, Component>>>(Filter.SCREENS, screens => ({
    ...screens,
    'Streaming.Index': defineAsyncComponent(() => import('./StreamingScreen.vue')),
  }))

  addToHookSlot('app.top', StreamingBar, 40)
}
