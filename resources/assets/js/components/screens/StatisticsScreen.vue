<template>
  <ScreenBase>
    <template #header>
      <ScreenHeader layout="collapsed">{{ t('screens.statistics.title') }}</ScreenHeader>
    </template>

    <div class="flex flex-col flex-1 gap-14">
      <section
        v-if="!isGuest && (loadingLibraryStatistics || libraryStatistics.length)"
        :aria-busy="loadingLibraryStatistics"
        aria-labelledby="statistics-storage"
        class="flex flex-col gap-6"
      >
        <h2 id="statistics-storage" class="text-3xl font-thin text-k-fg">
          {{ t('screens.statistics.storage') }}
        </h2>
        <div
          v-if="loadingLibraryStatistics"
          role="status"
          aria-busy="true"
          :aria-label="t('misc.loading')"
          class="grid grid-cols-2 md:grid-cols-4 gap-4"
          data-testid="library-statistics-skeleton"
        >
          <StatisticTileSkeleton v-for="i in 4" :key="i" />
        </div>
        <LibraryStatistics v-else :statistics="libraryStatistics" />
      </section>

      <section aria-labelledby="statistics-listening" class="flex flex-col flex-1 gap-10">
        <h2 id="statistics-listening" class="text-3xl font-thin text-k-fg">
          {{ t('screens.statistics.listening') }}
        </h2>
        <SegmentedControl v-model="period" :options="periodOptions" class="self-start" name="listening-period" />

        <div
          v-if="loading"
          role="status"
          aria-busy="true"
          :aria-label="t('misc.loading')"
          class="flex flex-col gap-10"
          data-testid="statistics-skeleton"
        >
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <StatisticTileSkeleton v-for="i in 8" :key="i" />
          </div>
          <div class="skeleton">
            <div class="pulse h-64 rounded-md" />
          </div>
        </div>

        <ScreenEmptyState v-else-if="!listeningStatistics?.summary.plays" data-testid="statistics-empty">
          <template #icon>
            <TrendingUpIcon :size="96" />
          </template>
          {{ t('screens.statistics.noPlays') }}
        </ScreenEmptyState>

        <div v-else class="flex flex-col gap-10" data-testid="statistics">
          <ListeningSummary :statistics="listeningStatistics" />

          <section class="flex flex-col gap-6">
            <SegmentedControl v-model="measure" :options="measureOptions" class="self-start" name="listening-measure" />
            <ListeningBarChart :bars="listeningOverTime" :measure :title="t('screens.statistics.overTime')" />

            <div class="grid md:grid-cols-2 gap-10">
              <ListeningBarChart :bars="listeningByWeekday" :measure :title="t('screens.statistics.byWeekday')" />
              <ListeningBarChart :bars="listeningByHour" :measure :title="t('screens.statistics.byHour')" />
            </div>
          </section>

          <ShelfSection v-if="listeningStatistics.top_artists.length">
            <template #header>{{ t('screens.statistics.topArtists') }}</template>
            <Carousel>
              <TopArtistCard
                v-for="(entry, i) in listeningStatistics.top_artists"
                :key="entry.artist.id"
                :album-cover="entry.album_cover"
                :artist="entry.artist"
                :listening-time="entry.listening_time"
                :rank="i + 1"
              />
            </Carousel>
          </ShelfSection>

          <ShelfSection v-if="listeningStatistics.top_songs.length">
            <template #header>{{ t('screens.statistics.topSongs') }}</template>
            <RankedColumns :items="topSongs" />
          </ShelfSection>

          <ShelfSection v-if="listeningStatistics.top_albums.length">
            <template #header>{{ t('screens.statistics.topAlbums') }}</template>
            <Carousel>
              <TopAlbumCard
                v-for="(entry, i) in listeningStatistics.top_albums"
                :key="entry.album.id"
                :album="entry.album"
                :listening-time="entry.listening_time"
                :rank="i + 1"
              />
            </Carousel>
          </ShelfSection>

          <ShelfSection v-if="topGenres.length">
            <template #header>{{ t('screens.statistics.topGenres') }}</template>
            <RankedColumns :items="topGenres" />
          </ShelfSection>
        </div>
      </section>
    </div>
  </ScreenBase>
</template>

<script lang="ts" setup>
import { TrendingUpIcon } from 'lucide-vue-next'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { statisticsService } from '@/services/statisticsService'
import { pluralize } from '@/utils/formatters'
import { useAuthorization } from '@/composables/useAuthorization'
import { useBranding } from '@/composables/useBranding'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { useRouter } from '@/composables/useRouter'
import type { ListeningMeasure, ListeningPeriod } from '@/utils/listeningStatistics'
import {
  formatListeningMinutes,
  getListeningByHour,
  getListeningByWeekday,
  getListeningOverTime,
} from '@/utils/listeningStatistics'

import ScreenBase from '@/components/screens/ScreenBase.vue'
import ScreenEmptyState from '@/components/ui/ScreenEmptyState.vue'
import ScreenHeader from '@/components/ui/ScreenHeader.vue'
import SegmentedControl from '@/components/ui/SegmentedControl.vue'
import Carousel from '@/components/ui/Carousel.vue'
import ShelfSection from '@/components/ui/ShelfSection.vue'
import LibraryStatistics from '@/components/screens/statistics/LibraryStatistics.vue'
import StatisticTileSkeleton from '@/components/screens/statistics/StatisticTileSkeleton.vue'
import ListeningSummary from '@/components/screens/statistics/ListeningSummary.vue'
import ListeningBarChart from '@/components/screens/statistics/ListeningBarChart.vue'
import RankedColumns from '@/components/screens/statistics/RankedColumns.vue'
import TopAlbumCard from '@/components/screens/statistics/TopAlbumCard.vue'
import TopArtistCard from '@/components/screens/statistics/TopArtistCard.vue'

const { t } = useI18n()

const PERIOD_LABEL_KEYS: Record<ListeningPeriod, string> = {
  week: 'screens.statistics.periodWeek',
  month: 'screens.statistics.periodMonth',
  year: 'screens.statistics.periodYear',
  all: 'screens.statistics.periodAll',
}

const periodOptions = computed(() =>
  (Object.keys(PERIOD_LABEL_KEYS) as ListeningPeriod[]).map(value => ({
    value,
    label: t(PERIOD_LABEL_KEYS[value]),
  })),
)

const { url, onScreenActivated } = useRouter()
const { handleHttpError } = useErrorHandler()
const { cover: defaultCover } = useBranding()
const { currentUser } = useAuthorization()

const isGuest = computed(() => currentUser.value.role === 'guest')

const period = ref<ListeningPeriod>('month')
const listeningStatistics = ref<ListeningStatistics | null>(null)
const libraryStatistics = ref<LibraryStatistic[]>([])
const loadingLibraryStatistics = ref(true)
const loading = ref(false)

const MEASURE_LABEL_KEYS: Record<ListeningMeasure, string> = {
  plays: 'screens.statistics.plays',
  minutes: 'screens.statistics.minutes',
}

const measureOptions = computed(() =>
  (Object.keys(MEASURE_LABEL_KEYS) as ListeningMeasure[]).map(value => ({
    value,
    label: t(MEASURE_LABEL_KEYS[value]),
  })),
)

const measure = ref<ListeningMeasure>('plays')

const hourlyListening = computed(() => listeningStatistics.value?.hourly_listening ?? [])
const listeningOverTime = computed(() => getListeningOverTime(hourlyListening.value, period.value, measure.value))
const listeningByWeekday = computed(() => getListeningByWeekday(hourlyListening.value, measure.value))
const listeningByHour = computed(() => getListeningByHour(hourlyListening.value, measure.value))

const topSongs = computed(() =>
  (listeningStatistics.value?.top_songs ?? []).map(({ song, plays }) => ({
    key: song.id,
    title: song.title,
    subtitle: `${song.artist_name} · ${pluralize(plays, 'play')}`,
    href: url('albums.show', { id: song.album_id }),
    image: song.album_small_cover || defaultCover,
  })),
)

const topGenres = computed(() =>
  (listeningStatistics.value?.top_genres ?? []).map(({ id, name, listening_time }) => ({
    key: id,
    title: name,
    subtitle: formatListeningMinutes(listening_time),
    href: url('genres.show', { id }),
  })),
)

let latestRequestId = 0

const fetchStatistics = async () => {
  const requestId = ++latestRequestId
  const isLatestRequest = () => requestId === latestRequestId

  loading.value = true

  try {
    const result = await statisticsService.fetchListeningStatistics(period.value)

    if (isLatestRequest()) {
      listeningStatistics.value = result
    }
  } catch (error: unknown) {
    if (isLatestRequest()) {
      handleHttpError(error)
    }
  } finally {
    if (isLatestRequest()) {
      loading.value = false
    }
  }
}

const fetchLibraryStatistics = async () => {
  try {
    libraryStatistics.value = await statisticsService.fetchLibraryStatistics()
  } catch (error: unknown) {
    handleHttpError(error)
  } finally {
    loadingLibraryStatistics.value = false
  }
}

watch(period, fetchStatistics)

onScreenActivated('Statistics', () => {
  if (!isGuest.value) {
    fetchLibraryStatistics()
  }

  fetchStatistics()
})
</script>
