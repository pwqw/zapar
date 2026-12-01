<template>
  <ScreenBase>
    <template #header>
      <ScreenHeaderSkeleton v-if="loading && !station" role="status" aria-busy="true" :aria-label="t('ui.loading')" />

      <ScreenHeader v-if="station" :disabled="loading">
        {{ station.name }}

        <template #thumbnail>
          <RadioStationThumbnail :station @clicked="togglePlayback" />
        </template>

        <template v-if="station.description || station.homepage_url" #meta>
          <span v-if="station.description" class="line-clamp-3" :title="station.description">
            {{ station.description }}
          </span>
          <a
            v-if="station.homepage_url"
            :href="station.homepage_url"
            class="block underline"
            rel="noopener noreferrer"
            target="_blank"
          >
            {{ t('radio.homepageUrl') }}
          </a>
        </template>

        <template #controls>
          <div class="flex items-center gap-2">
            <Btn variant="highlight" uppercase @click.prevent="togglePlayback">
              <Icon :icon="isPlaying ? faStop : faPlay" fixed-width />
              {{ isPlaying ? t('ui.buttons.stop') : t('ui.buttons.play') }}
            </Btn>

            <FavoriteButton v-if="station.favorite" :favorite="station.favorite" @toggle="toggleFavorite" />

            <HookSlot name="resource.detail.actions" :context="{ resource: station, resourceType: 'radio-station' }" />
          </div>
        </template>
      </ScreenHeader>
    </template>

    <ScreenEmptyState v-if="!loading && !station">
      <template #icon>
        <RadioIcon :size="96" />
      </template>
      {{ t('emptyStates.radiosNotFound') }}
    </ScreenEmptyState>
  </ScreenBase>
</template>

<script lang="ts" setup>
import { faPlay, faStop } from '@fortawesome/free-solid-svg-icons'
import { RadioIcon } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { usePageTitle } from '@/composables/usePageTitle'
import { useRouter } from '@/composables/useRouter'
import { playback } from '@/services/playbackManager'
import { radioStationStore } from '@/stores/radioStationStore'
import { defineAsyncComponent } from '@/utils/helpers'

import HookSlot from '@/components/utils/HookSlot.vue'
import ScreenBase from '@/components/screens/ScreenBase.vue'
import ScreenEmptyState from '@/components/ui/ScreenEmptyState.vue'
import ScreenHeader from '@/components/ui/ScreenHeader.vue'
import ScreenHeaderSkeleton from '@/components/ui/ScreenHeaderSkeleton.vue'
import Btn from '@/components/ui/form/Btn.vue'
import RadioStationThumbnail from '@/components/radio/RadioStationThumbnail.vue'

const FavoriteButton = defineAsyncComponent(() => import('@/components/ui/FavoriteButton.vue'))

const { t } = useI18n()
const { getRouteParam, onScreenActivated } = useRouter()

const loading = ref(false)
const id = ref(getRouteParam('id') ?? '')
const station = computed(() => radioStationStore.byId(id.value))
const isPlaying = computed(() => station.value?.playback_state === 'Playing')

const loadStation = async () => {
  id.value = getRouteParam('id') ?? ''

  if (!id.value || station.value || loading.value) {
    return
  }

  loading.value = true

  try {
    await radioStationStore.fetchAll()
  } catch (error: unknown) {
    useErrorHandler().handleHttpError(error)
  } finally {
    loading.value = false
  }
}

const togglePlayback = async () => {
  if (!station.value) {
    return
  }

  const playbackService = playback('radio')

  if (isPlaying.value) {
    await playbackService.stop()
  } else {
    await playbackService.play(station.value)
  }
}

const toggleFavorite = () => {
  if (station.value) {
    void radioStationStore.toggleFavorite(station.value)
  }
}

onScreenActivated('Radio.Station', loadStation)

usePageTitle().useScreenTitle('Radio.Station', () => station.value?.name)
</script>
