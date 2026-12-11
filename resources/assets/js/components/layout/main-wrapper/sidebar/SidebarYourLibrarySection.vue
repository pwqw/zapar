<template>
  <SidebarSection>
    <template #header>
      <SidebarSectionHeader>{{ $t('sidebar.yourLibrary') }}</SidebarSectionHeader>
    </template>

    <ul class="menu">
      <SidebarItem :href="url('songs.index')" :active="isCurrentScreen('Songs')">
        <template #icon>
          <Icon :icon="faMusic" fixed-width />
        </template>
        {{ $t('sidebar.allSongs') }}
      </SidebarItem>
      <SidebarItem
        v-for="item in libraryItems"
        :key="item.route"
        :href="url(item.route)"
        :active="isCurrentScreen(...item.screens)"
      >
        <template #icon>
          <Icon :icon="item.icon" fixed-width />
        </template>
        {{ $t(item.labelKey) }}
      </SidebarItem>
      <SidebarItem :href="url('albums.index')" :active="isCurrentScreen('Albums', 'Album')">
        <template #icon>
          <Icon :icon="faCompactDisc" fixed-width />
        </template>
        {{ $t('sidebar.albums') }}
      </SidebarItem>
      <SidebarItem :href="url('artists.index')" :active="isCurrentScreen('Artists', 'Artist')">
        <template #icon>
          <MicVocalIcon :size="16" />
        </template>
        {{ $t('sidebar.artists') }}
      </SidebarItem>
      <SidebarItem :href="url('genres.index')" :active="isCurrentScreen('Genres', 'Genre')">
        <template #icon>
          <GuitarIcon :size="16" />
        </template>
        {{ $t('sidebar.genres') }}
      </SidebarItem>
      <YouTubeSidebarItem v-if="youtubeVideoTitle" data-testid="youtube" :active="isCurrentScreen('YouTube')">
        {{ youtubeVideoTitle }}
      </YouTubeSidebarItem>
      <SidebarItem
        v-if="showsPodcasts"
        :href="url('podcasts.index')"
        :active="isCurrentScreen('Podcasts', 'Podcast', 'Episode')"
      >
        <template #icon>
          <Icon :icon="faPodcast" fixed-width />
        </template>
        {{ $t('sidebar.podcasts') }}
      </SidebarItem>
      <SidebarItem
        v-if="usesRadio"
        :href="url('radio-stations.index')"
        :active="isCurrentRoute('radio-stations.index')"
      >
        <template #icon>
          <RadioIcon :size="16" />
        </template>
        {{ $t('sidebar.radio') }}
      </SidebarItem>
      <SidebarItem :href="url('statistics')" :active="isCurrentScreen('Statistics')">
        <template #icon>
          <TrendingUpIcon :size="16" />
        </template>
        {{ $t('screens.statistics.title') }}
      </SidebarItem>
      <SidebarItem v-if="supportsOffline" :href="url('offline-songs')" :active="isCurrentScreen('OfflineSongs')">
        <template #icon>
          <Icon :icon="faCloudArrowDown" fixed-width />
        </template>
        {{ $t('sidebar.availableOffline') }}
      </SidebarItem>
      <MediaBrowserMenuItem v-if="usesMediaBrowser" :active="isCurrentScreen('MediaBrowser')" />
    </ul>
  </SidebarSection>
</template>

<script lang="ts" setup>
import { faCloudArrowDown, faCompactDisc, faMusic, faPodcast } from '@fortawesome/free-solid-svg-icons'
import type { IconDefinition } from '@fortawesome/fontawesome-svg-core'
import { GuitarIcon, MicVocalIcon, RadioIcon, TrendingUpIcon } from 'lucide-vue-next'
import { unescape } from 'lodash-es'
import { computed, ref, toRef } from 'vue'
import type { RouteName } from '@/config/routes'
import { Filter } from '@/config/hooks'
import { applyFilters } from '@/hooks'
import { useOfflinePlayback } from '@/composables/useOfflinePlayback'
import { eventBus } from '@/utils/eventBus'
import { useRouter } from '@/composables/useRouter'
import { commonStore } from '@/stores/commonStore'
import { usePolicies } from '@/composables/usePolicies'

import SidebarSection from '@/components/layout/main-wrapper/sidebar/SidebarSection.vue'
import SidebarSectionHeader from '@/components/layout/main-wrapper/sidebar/SidebarSectionHeader.vue'
import SidebarItem from '@/components/layout/main-wrapper/sidebar/SidebarItem.vue'
import YouTubeSidebarItem from '@/components/layout/main-wrapper/sidebar/YouTubeSidebarItem.vue'
import MediaBrowserMenuItem from '@/components/layout/main-wrapper/sidebar/MediaBrowserMenuItem.vue'

export interface LibrarySidebarItem {
  labelKey: string
  icon: IconDefinition
  route: RouteName
  screens: ScreenName[]
}

const libraryItems = applyFilters<LibrarySidebarItem[]>(Filter.LIBRARY_SIDEBAR_ITEMS, [])

const youtubeVideoTitle = ref<string | null>(null)
const { url, isCurrentScreen, isCurrentRoute } = useRouter()

const usesMediaBrowser = toRef(commonStore.state, 'uses_media_browser')
const usesPodcasts = toRef(commonStore.state, 'uses_podcasts')
const usesRadio = toRef(commonStore.state, 'uses_radio')
const { offlineAudioSupported, swReady, cachedSongCount } = useOfflinePlayback()
// ToDo: restore the offline section once audio caching is back; the SW no longer caches audio.
const supportsOffline = computed(() => offlineAudioSupported && swReady.value && cachedSongCount.value > 0)
const isDemo = window.KOEL.is_demo
const { currentUserCan } = usePolicies()
const showsPodcasts = computed(() => usesPodcasts.value && !isDemo && currentUserCan.addPodcast())

eventBus.on('PLAY_YOUTUBE_VIDEO', payload => (youtubeVideoTitle.value = unescape(payload.title)))
</script>
