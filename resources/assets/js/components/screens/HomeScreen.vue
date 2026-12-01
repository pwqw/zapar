<template>
  <ScreenBase id="homeWrapper">
    <template #header>
      <ScreenHeader layout="collapsed">
        {{ greeting }}
        <template #controls>
          <button
            v-if="!libraryEmpty"
            v-koel-tooltip
            type="button"
            class="w-9 h-9 rounded-full flex items-center justify-center text-k-fg-70 hover:text-k-fg hover:bg-k-fg-5 transition shrink-0"
            data-testid="reorder-home-blocks-btn"
            @click="openReorderModal"
          >
            <ListChevronsUpDownIcon class="w-5 h-5" />
            <span class="sr-only">{{ t('screens.reorderHomeBlocks') }}</span>
          </button>
        </template>
      </ScreenHeader>
    </template>

    <ScreenEmptyState v-if="libraryEmpty">
      <template #icon>
        <Icon :icon="faVolumeOff" />
      </template>
      {{ t('screens.home.noSongs') }}
      <EmptyLibraryHint />
    </ScreenEmptyState>

    <div v-else class="home-sections space-y-12 w-full">
      <component
        v-for="block in orderedBlocks"
        :key="block.id"
        :is="block.component"
        v-bind="block.props"
        :loading
        :data-testid="block.id"
      />
      <BtnScrollToTop />
    </div>
  </ScreenBase>
</template>

<script lang="ts" setup>
import { faVolumeOff } from '@fortawesome/free-solid-svg-icons'
import { ListChevronsUpDownIcon } from 'lucide-vue-next'
import { sample } from 'lodash-es'
import type { Component } from 'vue'
import { computed, defineAsyncComponent, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { eventBus } from '@/utils/eventBus'
import { Filter } from '@/config/hooks'
import { applyFilters } from '@/hooks'
import { commonStore } from '@/stores/commonStore'
import { overviewStore } from '@/stores/overviewStore'
import { preferenceStore } from '@/stores/preferenceStore'
import { userStore } from '@/stores/userStore'
import { useRouter } from '@/composables/useRouter'
import { useModal } from '@/composables/useModal'
import { useErrorHandler } from '@/composables/useErrorHandler'

import RecentlyPlayedPlayables from '@/components/screens/home/RecentlyPlayedPlayables.vue'
import AlbumArtistShelf from '@/components/screens/home/AlbumArtistShelf.vue'
import PlayableShelf from '@/components/screens/home/PlayableShelf.vue'
import SimilarSongs from '@/components/screens/home/SimilarSongs.vue'
import ScreenHeader from '@/components/ui/ScreenHeader.vue'
import ScreenEmptyState from '@/components/ui/ScreenEmptyState.vue'
import BtnScrollToTop from '@/components/ui/BtnScrollToTop.vue'
import ScreenBase from '@/components/screens/ScreenBase.vue'
import EmptyLibraryHint from '@/components/ui/EmptyLibraryHint.vue'

const ReorderBlocksModal = defineAsyncComponent(() => import('@/components/screens/home/ReorderBlocksModal.vue'))

export interface HomeBlock {
  id: string
  label: string
  component: Component
  props?: Record<string, unknown>
}

const { t, tm, rt } = useI18n()

const blocks = computed(() =>
  applyFilters<HomeBlock[]>(Filter.HOME_BLOCKS, [
    { id: 'recently-played-songs', label: t('screens.recentlyPlayed'), component: RecentlyPlayedPlayables },
    {
      id: 'recently-added-albums',
      label: t('ui.tooltips.latestAlbums'),
      component: AlbumArtistShelf,
      props: {
        header: t('ui.tooltips.latestAlbums'),
        stateKey: 'recentlyAddedAlbums',
        emptyText: t('screens.noAlbumsAddedYet'),
      },
    },
    { id: 'similar-songs', label: t('ui.tooltips.youMightAlsoLike'), component: SimilarSongs },
    {
      id: 'most-played-albums',
      label: t('screens.topAlbums'),
      component: AlbumArtistShelf,
      props: { header: t('screens.topAlbums'), stateKey: 'mostPlayedAlbums', emptyText: t('screens.noAlbumsFound') },
    },
    {
      id: 'most-played-songs',
      label: t('screens.mostPlayed'),
      component: PlayableShelf,
      props: {
        header: t('screens.mostPlayed'),
        stateKey: 'mostPlayedSongs',
        emptyText: t('emptyStates.mostPlayedEmpty'),
      },
    },
    {
      id: 'most-played-artists',
      label: t('screens.topArtists'),
      component: AlbumArtistShelf,
      props: { header: t('screens.topArtists'), stateKey: 'mostPlayedArtists', emptyText: t('screens.noArtistsFound') },
    },
    {
      id: 'recently-added-songs',
      label: t('screens.newSongs'),
      component: PlayableShelf,
      props: {
        header: t('screens.newSongs'),
        stateKey: 'recentlyAddedSongs',
        emptyText: t('screens.noSongsAvailable'),
      },
    },
    {
      id: 'recently-added-artists',
      label: t('ui.tooltips.newArtists'),
      component: AlbumArtistShelf,
      props: {
        header: t('ui.tooltips.newArtists'),
        stateKey: 'recentlyAddedArtists',
        emptyText: t('ui.tooltips.noNewArtists'),
      },
    },
    {
      id: 'least-played-songs',
      label: t('ui.tooltips.hiddenGems'),
      component: PlayableShelf,
      props: {
        header: t('ui.tooltips.hiddenGems'),
        stateKey: 'leastPlayedSongs',
        emptyText: t('ui.tooltips.noSongsRediscover'),
      },
    },
    {
      id: 'random-songs',
      label: t('screens.randomSongs'),
      component: PlayableShelf,
      props: {
        header: t('screens.randomSongs'),
        stateKey: 'randomSongs',
        emptyText: t('screens.noSongsAvailable'),
        refresh: () => overviewStore.refreshRandomSongs(),
      },
    },
    {
      id: 'random-albums',
      label: t('screens.randomAlbums'),
      component: AlbumArtistShelf,
      props: {
        header: t('screens.randomAlbums'),
        stateKey: 'randomAlbums',
        emptyText: t('emptyStates.noAlbumsYet'),
        refresh: () => overviewStore.refreshRandomAlbums(),
      },
    },
    {
      id: 'random-artists',
      label: t('screens.randomArtists'),
      component: AlbumArtistShelf,
      props: {
        header: t('screens.randomArtists'),
        stateKey: 'randomArtists',
        emptyText: t('emptyStates.noArtistsYet'),
        refresh: () => overviewStore.refreshRandomArtists(),
      },
    },
  ]),
)

const { openModal } = useModal()

const greeting = computed(() => {
  if (!userStore.current) {
    return ''
  }

  const greetings = tm('screens.home.greetings') as unknown as string[]

  return rt(sample(greetings)!, { name: userStore.current.name })
})
const libraryEmpty = computed(() => commonStore.state.song_length === 0)

const loading = ref(false)
let initialized = false
let overviewOutdated = false

const orderBlocks = (blocksToOrder: HomeBlock[], savedOrder: string[]) => {
  const ordered = savedOrder
    .map(id => blocksToOrder.find(block => block.id === id))
    .filter((block): block is HomeBlock => Boolean(block))

  blocksToOrder.forEach((block, index) => {
    if (ordered.includes(block)) {
      return
    }

    const predecessor = blocksToOrder[index - 1]
    ordered.splice(predecessor ? ordered.indexOf(predecessor) + 1 : 0, 0, block)
  })

  return ordered
}

const orderedBlocks = computed(() => orderBlocks(blocks.value, preferenceStore.home_blocks_order ?? []))

const openReorderModal = () =>
  openModal<'REORDER_HOME_BLOCKS'>(ReorderBlocksModal, {
    blocks: orderedBlocks.value.map(({ id, label }) => ({ id, label })),
  })

eventBus
  .on('SONGS_DELETED', () => overviewStore.fetch())
  .on('SONGS_UPDATED', () => overviewStore.fetch())
  .on('ALBUM_MERGED', () => overviewStore.fetch())
  .on('ARTIST_MERGED', () => overviewStore.fetch())
  .on('SONG_UPLOADED', () => {
    overviewOutdated = true
  })

useRouter().onScreenActivated('Home', async () => {
  if (!initialized) {
    overviewOutdated = false
    loading.value = true
    try {
      await overviewStore.fetch()
      initialized = true
    } catch (error: unknown) {
      useErrorHandler('dialog').handleHttpError(error)
    } finally {
      loading.value = false
    }
  } else if (overviewOutdated) {
    overviewOutdated = false
    await overviewStore.fetch()
  }
})
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';
.home-sections {
  @apply min-w-0;

  > * {
    @apply min-w-0;
  }

  > *:not(:first-child) {
    @apply relative;

    /* Divider sits in the gap between blocks. */
    &::before {
      @apply content-[''] absolute -top-6 left-0 right-0 -mx-6 h-px bg-k-fg-5;
    }
  }
}
</style>
