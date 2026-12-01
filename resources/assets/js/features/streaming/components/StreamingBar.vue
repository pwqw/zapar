<template>
  <div
    v-if="visible && station"
    role="region"
    :aria-label="t('radio.streaming')"
    class="flex flex-col gap-2 border-b border-k-fg-10 bg-k-fg-5 px-4 py-2 text-sm text-k-fg sm:flex-row sm:items-center sm:gap-4"
  >
    <div class="flex min-w-0 flex-col gap-0.5 sm:flex-row sm:items-baseline sm:gap-2">
      <p class="truncate font-medium" :title="station.name">{{ station.name }}</p>

      <p v-if="!error" aria-live="polite" class="truncate text-k-text-secondary" :title="statusTitle">
        {{ statusText }}
      </p>
    </div>

    <p v-if="error" role="alert" class="min-w-0 text-k-danger sm:flex-1">{{ t(error.key) }}</p>

    <div class="flex flex-wrap items-center gap-2 sm:ml-auto">
      <Btn v-if="error?.canRetry" size="small" variant="ghost" @click.prevent="retry">
        {{ t('radio.error.retry') }}
      </Btn>

      <Btn size="small" variant="neutral" @click.prevent="openPlayer">
        {{ t('radio.open_player') }}
      </Btn>

      <Btn size="small" variant="ghost" @click.prevent="stop">
        {{ t('radio.stop') }}
      </Btn>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from '@/composables/useRouter'
import { radioStationStore } from '@/stores/radioStationStore'
import { useStreamingPlayback } from '@/features/streaming/composables/useStreamingPlayback'

import Btn from '@/components/ui/form/Btn.vue'

const { t } = useI18n()
const { go, isCurrentScreen, url } = useRouter()
const { currentStation, error, isConnecting, retry, stop } = useStreamingPlayback()

const onStreamingScreen = computed(() => isCurrentScreen('Streaming.Index'))

const station = computed<RadioStation | null>(() => radioStationStore.current ?? currentStation.value)

const visible = computed(() => {
  if (!station.value || onStreamingScreen.value) {
    return false
  }

  return station.value.playback_state === 'Playing' || Boolean(error.value)
})

const statusText = computed(() => {
  if (!station.value || isConnecting(station.value)) {
    return t('radio.connecting')
  }

  return radioStationStore.nowPlaying.value ?? t('radio.live')
})

const statusTitle = computed(() => {
  if (station.value && isConnecting(station.value)) {
    return t('radio.connecting')
  }

  return radioStationStore.nowPlaying.value ?? t('radio.now_playing_unavailable')
})

const openPlayer = () => go(url('radio-stations.index'))
</script>
