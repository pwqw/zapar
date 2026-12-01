<template>
  <div class="relative group" @click.capture="blockMixedContentPlayback" @dblclick.capture="blockMixedContentPlayback">
    <RadioStationCard :station :layout />

    <Btn
      variant="ghost"
      size="small"
      class="absolute right-2 top-2 z-20"
      :aria-label="toggleLabel"
      :aria-pressed="isPlaying"
      :disabled="connecting"
      @click.stop="togglePlayback"
    >
      <SquareStopIcon v-if="isPlaying" :size="16" aria-hidden="true" />
      <PlayIcon v-else :size="16" aria-hidden="true" />
    </Btn>

    <span
      v-if="liveText"
      aria-live="polite"
      class="absolute left-2 bottom-2 z-20 max-w-[calc(100%-1rem)] truncate rounded-md bg-k-bg-60 px-2 py-1 text-xs text-k-fg"
      :title="trackTitleText"
    >
      {{ liveText }}
    </span>

    <p
      v-if="mixedContentBlocked"
      role="alert"
      class="mt-1 rounded-md border border-k-danger px-2 py-1 text-xs text-k-danger"
    >
      {{ t('radio.error.mixed_content') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { PlayIcon, SquareStopIcon } from 'lucide-vue-next'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import RadioStationCard from '@/components/radio/RadioStationCard.vue'
import Btn from '@/components/ui/form/Btn.vue'
import { useStreamingPlayback } from '@/features/streaming/composables/useStreamingPlayback'

const props = withDefaults(defineProps<{ station: RadioStation; layout?: CardLayout }>(), {
  layout: 'full',
})

const { t } = useI18n()
const { hasMixedContentError, isActive, isConnecting, isMixedContent, play, stop, trackLabel, trackTitle } =
  useStreamingPlayback()

const isPlaying = computed(() => isActive(props.station))
const connecting = computed(() => isConnecting(props.station))
const liveText = computed(() => trackLabel(props.station))
const trackTitleText = computed(() => trackTitle(props.station))
const mixedContentBlocked = computed(() => hasMixedContentError(props.station))

const toggleLabel = computed(() => `${isPlaying.value ? t('radio.stop') : t('radio.play')} ${props.station.name}`)

const togglePlayback = async () => {
  if (isPlaying.value) {
    await stop()
  } else {
    await play(props.station)
  }
}

const blockMixedContentPlayback = (event: MouseEvent) => {
  if (!isMixedContent(props.station)) {
    return
  }

  event.preventDefault()
  event.stopPropagation()
  play(props.station)
}
</script>
