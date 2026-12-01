<template>
  <ScreenBase>
    <template #header>
      <ScreenHeader layout="collapsed" :disabled="loading">
        {{ $t('screens.streamingIndex') }}

        <template #controls>
          <div class="flex gap-2">
            <FavoritesOnlyToggle :active="preferences.radio_stations_favorites_only" @toggle="toggleFavoritesOnly" />

            <RadioStationListSorter
              v-if="preferences.radio_stations_view_mode !== 'table'"
              :field="preferences.radio_stations_sort_field"
              :order="preferences.radio_stations_sort_order"
              @sort="sort"
            />

            <ListFilter />

            <Btn v-if="canAdd" size="small" variant="highlight" @click.prevent="requestAddStationForm">
              <PlusIcon :size="16" aria-hidden="true" />
              <span class="sr-only">{{ $t('radio.addStation') }}</span>
            </Btn>

            <ViewModeSwitch v-model="preferences.radio_stations_view_mode" secondary="table" />
          </div>
        </template>
      </ScreenHeader>
    </template>

    <div
      v-if="error"
      role="alert"
      class="m-6 flex flex-wrap items-center gap-3 rounded-md border border-k-danger p-4 text-k-danger"
    >
      {{ $t(error.key) }}
      <Btn v-if="error.canRetry" variant="ghost" size="small" @click.prevent="retry">
        {{ $t('radio.error.retry') }}
      </Btn>
    </div>

    <ScreenEmptyState v-if="noStations">
      <template #icon>
        <RadioIcon :size="96" aria-hidden="true" />
      </template>
      <template v-if="preferences.radio_stations_favorites_only">
        <h2 class="block">{{ $t('emptyStates.noFavoriteStations') }}</h2>
      </template>
      <template v-else>
        <h2 class="block">{{ $t('radio.empty.title') }}</h2>
        <span v-if="canAdd" class="secondary block">{{ $t('radio.empty.hint') }}</span>
        <Btn v-if="canAdd" variant="highlight" size="small" class="mt-2" @click.prevent="requestAddStationForm">
          {{ $t('radio.empty.action') }}
        </Btn>
      </template>
    </ScreenEmptyState>

    <div v-else-if="preferences.radio_stations_view_mode === 'table'" class="-m-6 flex-1 flex flex-col min-h-0">
      <div v-if="showSkeletons" class="flex flex-col" role="status" aria-busy="true" :aria-label="$t('ui.loading')">
        <RadioStationTableRowSkeleton v-for="i in 12" :key="i" />
      </div>
      <RadioStationTable
        v-else
        :stations
        :field="preferences.radio_stations_sort_field"
        :order="preferences.radio_stations_sort_order"
        @sort="sort"
        @toggle-favorite="toggleFavorite"
      />
    </div>
    <ScreenHeaderScrollBox v-else class="-m-6 flex-1">
      <GridListView
        ref="grid"
        :view-mode="preferences.radio_stations_view_mode"
        :aria-label="$t('radio.streaming')"
        data-testid="streaming-grid"
      >
        <div v-if="showSkeletons" role="status" aria-busy="true" :aria-label="$t('ui.loading')" class="contents">
          <RadioStationCardSkeleton v-for="i in 10" :key="i" :layout="itemLayout" />
        </div>
        <template v-else>
          <StreamingStationCard v-for="station in stations" :key="station.id" :station :layout="itemLayout" />
          <BtnScrollToTop />
        </template>
      </GridListView>
    </ScreenHeaderScrollBox>
  </ScreenBase>
</template>

<script setup lang="ts">
import { orderBy } from 'lodash-es'
import { PlusIcon, RadioIcon } from 'lucide-vue-next'
import { computed, onMounted, provide, ref, toRef } from 'vue'
import { FilterKeywordsKey } from '@/config/symbols'
import { preferenceStore as preferences } from '@/stores/preferenceStore'
import { radioStationStore } from '@/stores/radioStationStore'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { useFuzzySearch } from '@/composables/useFuzzySearch'
import { useModal } from '@/composables/useModal'
import { usePolicies } from '@/composables/usePolicies'
import { defineAsyncComponent } from '@/utils/helpers'
import { useStreamingPlayback } from '@/features/streaming/composables/useStreamingPlayback'

import FavoritesOnlyToggle from '@/components/ui/FavoritesOnlyToggle.vue'
import GridListView from '@/components/ui/GridListView.vue'
import ListFilter from '@/components/ui/ListFilter.vue'
import RadioStationCardSkeleton from '@/components/radio/RadioStationCardSkeleton.vue'
import RadioStationListSorter from '@/components/radio/RadioStationListSorter.vue'
import RadioStationTable from '@/components/radio/RadioStationTable.vue'
import RadioStationTableRowSkeleton from '@/components/radio/RadioStationTableRowSkeleton.vue'
import ScreenBase from '@/components/screens/ScreenBase.vue'
import ScreenEmptyState from '@/components/ui/ScreenEmptyState.vue'
import ScreenHeader from '@/components/ui/ScreenHeader.vue'
import ScreenHeaderScrollBox from '@/components/ui/ScreenHeaderScrollBox.vue'
import ViewModeSwitch from '@/components/ui/ViewModeSwitch.vue'
import Btn from '@/components/ui/form/Btn.vue'
import BtnScrollToTop from '@/components/ui/BtnScrollToTop.vue'

import StreamingStationCard from './components/StreamingStationCard.vue'

const AddRadioStationForm = defineAsyncComponent(() => import('@/components/radio/AddRadioStationForm.vue'))

const { openModal } = useModal()
const { currentUserCan } = usePolicies()
const { error, retry } = useStreamingPlayback()
const fuzzy = useFuzzySearch<RadioStation>(toRef(radioStationStore.state, 'stations'), ['name', 'description'])

const loading = ref(false)
const keywords = ref('')
const grid = ref<InstanceType<typeof GridListView>>()

provide(FilterKeywordsKey, keywords)

const stations = computed(() =>
  orderBy(
    keywords.value ? fuzzy.search(keywords.value) : radioStationStore.state.stations,
    preferences.radio_stations_sort_field,
    preferences.radio_stations_sort_order,
  ).filter(station => (preferences.radio_stations_favorites_only ? station.favorite : true)),
)

const canAdd = computed(() => currentUserCan.addRadioStation())
const noStations = computed(() => !loading.value && stations.value.length === 0)
const showSkeletons = computed(() => loading.value && stations.value.length === 0)
const itemLayout = computed<CardLayout>(() => (preferences.radio_stations_view_mode === 'list' ? 'compact' : 'full'))

const fetchStations = async () => {
  if (loading.value) {
    return
  }

  loading.value = true

  try {
    await radioStationStore.fetchAll()
  } catch (error: any) {
    useErrorHandler().handleHttpError(error)
  } finally {
    loading.value = false
  }
}

const toggleFavoritesOnly = () => {
  preferences.radio_stations_favorites_only = !preferences.radio_stations_favorites_only
}

const sort = (field: RadioStationListSortField, order: SortOrder) => {
  preferences.radio_stations_sort_field = field
  preferences.radio_stations_sort_order = order
}

const toggleFavorite = (station: RadioStation) => radioStationStore.toggleFavorite(station)

const requestAddStationForm = () => openModal<'ADD_RADIO_STATION_FORM'>(AddRadioStationForm)

onMounted(async () => await fetchStations())
</script>
