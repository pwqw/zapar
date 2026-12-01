import type { Component } from 'vue'
import { Filter } from '@/config/hooks'
import { addFilter, addToHookSlot } from '@/hooks'
import { i18n } from '@/i18n'
import type { Route } from '@/router'
import { clientUrl } from '@/utils/clientUrl'
import { isEpisode } from '@/utils/typeGuards'
import { defineAsyncComponent } from '@/utils/helpers'

import LegacyLinkWarning from '@/features/share-metadata/components/LegacyLinkWarning.vue'
import ShareResourceAction from '@/features/share-metadata/components/ShareResourceAction.vue'
import ShareResourceMenuItem from '@/features/share-metadata/components/ShareResourceMenuItem.vue'

interface PlayableContextMenuSection {
  id: string
  component: Component
}

const LEGACY_LINK_WARNING_SECTION_ID = 'share-metadata-legacy-warning'

const radioStationRoute: Route = {
  name: 'radio-stations.show',
  path: '/radio/stations/:id',
  screen: 'Radio.Station',
  title: i18n.global.t('screens.radioStations'),
  constraints: {
    id: '[0-9A-Za-z]{26}',
  },
  meta: {
    public: true,
  },
}

const resolveEpisodeShareableUrl = (url: string, playable: Playable) => {
  if (isEpisode(playable)) {
    return clientUrl(`/episodes/${playable.id}`)
  }

  return url
}

const addLegacyLinkWarningSection = (sections: PlayableContextMenuSection[]): PlayableContextMenuSection[] => {
  const shareSectionIndex = sections.findIndex(section => section.id === 'share')

  if (shareSectionIndex === -1) {
    return sections
  }

  return [
    ...sections.slice(0, shareSectionIndex + 1),
    { id: LEGACY_LINK_WARNING_SECTION_ID, component: LegacyLinkWarning },
    ...sections.slice(shareSectionIndex + 1),
  ]
}

let isRegistered = false

export const register = () => {
  if (isRegistered) {
    return
  }

  isRegistered = true

  addFilter<string>(Filter.SHAREABLE_URL, resolveEpisodeShareableUrl)
  addFilter<PlayableContextMenuSection[]>(Filter.PLAYABLE_CONTEXT_MENU_SECTIONS, addLegacyLinkWarningSection)
  addFilter<Route[]>(Filter.ROUTES, routes => [...routes, radioStationRoute])
  addFilter<Partial<Record<ScreenName, Component>>>(Filter.SCREENS, screens => ({
    ...screens,
    'Radio.Station': defineAsyncComponent(() => import('@/features/share-metadata/components/RadioStationScreen.vue')),
  }))

  addToHookSlot('resource.context-menu', ShareResourceMenuItem)
  addToHookSlot('resource.detail.actions', ShareResourceAction)
}
