<template>
  <ScreenBase>
    <template #header>
      <ScreenHeader :disabled="loading" :layout="totalSongCount ? 'expanded' : 'collapsed'">
        {{ $t('mySongs.title') }}

        <template #thumbnail>
          <ThumbnailStack :thumbnails />
        </template>

        <template v-if="totalSongCount" #meta>
          <span>{{ pluralize(totalSongCount, 'song') }}</span>
          <span>{{ secondsToHumanReadable(summary.song_length) }}</span>
        </template>

        <template #controls>
          <div class="controls w-full flex justify-between items-center gap-4">
            <SongListControls
              v-if="totalSongCount"
              :config
              @play-all="playAll"
              @play-selected="playSelected"
              @refresh="initialize"
            />
          </div>
        </template>
      </ScreenHeader>
    </template>

    <SongListSkeleton v-if="showSkeletons" class="-m-6" role="status" aria-busy="true" :aria-label="$t('ui.loading')" />

    <ScreenEmptyState v-else-if="error" role="status">
      <template #icon>
        <Icon :icon="faTriangleExclamation" />
      </template>
      {{ $t('mySongs.error') }}
      <LinkButton variant="highlight" @click.prevent="initialize">{{ $t('mySongs.retry') }}</LinkButton>
    </ScreenEmptyState>

    <ScreenEmptyState v-else-if="showEmptyState" role="status">
      <template #icon>
        <Icon :icon="faVolumeOff" />
      </template>
      {{ $t('mySongs.empty') }}
    </ScreenEmptyState>

    <template v-else>
      <SongList
        v-if="songs.length > 0"
        class="-m-6"
        @sort="sort"
        @press:enter="onPressEnter"
        @scrolled-to-end="fetchNextPage"
      />
      <div v-if="loadingMore" role="status" class="py-4 text-center">{{ $t('ui.loading') }}</div>
    </template>
  </ScreenBase>
</template>

<script lang="ts" setup>
import { faTriangleExclamation, faVolumeOff } from '@fortawesome/free-solid-svg-icons'
import { computed, onMounted, ref } from 'vue'
import { pluralize, secondsToHumanReadable } from '@/utils/formatters'
import { playableStore } from '@/stores/playableStore'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { usePlayableList } from '@/composables/usePlayableList'
import { usePlayableListControls } from '@/composables/usePlayableListControls'
import { usePersistedSort } from '@/composables/usePersistedSort'
import { playback } from '@/services/playbackManager'
import { mySongsService } from '@/features/my-songs/services/mySongs'
import type { MySongsSummary } from '@/features/my-songs/services/mySongs'

import ScreenHeader from '@/components/ui/ScreenHeader.vue'
import SongListSkeleton from '@/components/playable/playable-list/PlayableListSkeleton.vue'
import ScreenEmptyState from '@/components/ui/ScreenEmptyState.vue'
import ScreenBase from '@/components/screens/ScreenBase.vue'
import LinkButton from '@/components/ui/form/LinkButton.vue'

const summary = ref<MySongsSummary>({ song_count: 0, song_length: 0 })
const totalSongCount = computed(() => summary.value.song_count)

const songs = ref<Playable[]>([])

// Empty context: a screen type such as "Songs" would enable continuous playback against a queue this screen doesn't own.
const {
  PlayableList: SongList,
  ThumbnailStack,
  thumbnails,
  selectedPlayables,
  onPressEnter,
  playSelected,
  sort: composableSort,
} = usePlayableList(songs, {}, { filterable: false, sortable: true, sortedOnServer: true })

const { PlayableListControls: SongListControls, config } = usePlayableListControls('MySongs', {
  refresh: true,
  filter: false,
})
const { getSavedSort, saveSort } = usePersistedSort('my-songs', 'title')
const { isAnonymous } = useAnonymousSession()

const loading = ref(true)
const loadingMore = ref(false)
const error = ref(false)

const cursor = ref<string | null>('')
const showSkeletons = computed(() => loading.value && songs.value.length === 0)
const showEmptyState = computed(
  () => !loading.value && !error.value && songs.value.length === 0 && (isAnonymous.value || totalSongCount.value === 0),
)

let { sortField, sortOrder } = getSavedSort()

let listVersion = 0

const firstSortField = () => (Array.isArray(sortField) ? sortField[0] : sortField)

const initialize = async () => {
  const requestedListVersion = ++listVersion

  songs.value = []
  selectedPlayables.value = []
  cursor.value = ''
  loadingMore.value = false
  error.value = false
  loading.value = true

  if (isAnonymous.value) {
    summary.value = { song_count: 0, song_length: 0 }
    loading.value = false
    return
  }

  try {
    const [summaryResponse, page] = await Promise.all([
      mySongsService.getMySongsSummary(),
      mySongsService.paginateMySongs({ sort: sortField, order: sortOrder, cursor: '' }),
    ])

    if (requestedListVersion !== listVersion) {
      return
    }

    summary.value = summaryResponse
    songs.value = playableStore.syncWithVault(page.data)
    cursor.value = page.meta.next_cursor
  } catch {
    if (requestedListVersion === listVersion) {
      error.value = true
    }
  } finally {
    if (requestedListVersion === listVersion) {
      loading.value = false
    }
  }
}

const fetchNextPage = async () => {
  if (cursor.value === null || loading.value || loadingMore.value) {
    return
  }

  const requestedListVersion = listVersion
  loadingMore.value = true

  try {
    const page = await mySongsService.paginateMySongs({ sort: sortField, order: sortOrder, cursor: cursor.value })

    if (requestedListVersion !== listVersion) {
      return
    }

    songs.value.push(...playableStore.syncWithVault(page.data))
    cursor.value = page.meta.next_cursor
  } catch (exception) {
    if (requestedListVersion === listVersion) {
      useErrorHandler().handleHttpError(exception)
    }
  } finally {
    if (requestedListVersion === listVersion) {
      loadingMore.value = false
    }
  }
}

const sort = async (field: MaybeArray<PlayableListSortField>, order: SortOrder) => {
  sortField = field
  sortOrder = order

  saveSort(field, order)

  await initialize()
}

const playAll = async (shuffle: boolean) => {
  try {
    const queue = shuffle
      ? await mySongsService.getMySongsQueue({ order: 'rand', limit: 500 })
      : await mySongsService.getMySongsQueue({ sort: firstSortField(), order: sortOrder, limit: 500 })

    await playback().queueAndPlay(playableStore.syncWithVault(queue), shuffle)
  } catch (exception) {
    useErrorHandler().handleHttpError(exception)
  }
}

onMounted(async () => {
  composableSort(sortField, sortOrder)
  await initialize()
})
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';
.collapsed .controls {
  @apply w-auto;
}
</style>
