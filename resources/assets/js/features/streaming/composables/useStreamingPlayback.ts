import { computed, onScopeDispose, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { playback } from '@/services/playbackManager'
import { radioStationStore } from '@/stores/radioStationStore'

const PLAYBACK_ERROR_KEYS: Record<RadioPlaybackErrorCode, string> = {
  network: 'radio.error.play_failed',
  'unsupported-format': 'radio.error.format_unsupported',
  'host-changed': 'radio.error.changed_server',
}

const MIXED_CONTENT_ERROR_KEY = 'radio.error.mixed_content'

const RETRYABLE_ERROR_CODES: readonly RadioPlaybackErrorCode[] = ['network', 'unsupported-format']

const CONNECTING_TIMEOUT = 15_000

const connectingStationIds = reactive(new Set<string>())
const connectingTimers = new Map<string, ReturnType<typeof setTimeout>>()
const currentStation = ref<RadioStation | null>(null)
const mixedContentErrorKey = ref<string | null>(null)
const mixedContentStationId = ref<string | null>(null)

export interface StreamingPlaybackError {
  key: string
  canRetry: boolean
}

export const isStreamBlockedByMixedContent = (streamUrl: string, pageProtocol: string): boolean =>
  pageProtocol === 'https:' && streamUrl.startsWith('http:')

const clearConnectingTimer = (stationId: string) => {
  const timer = connectingTimers.get(stationId)

  if (timer) {
    clearTimeout(timer)
    connectingTimers.delete(stationId)
  }
}

const removeConnectingStation = (stationId: string) => {
  clearConnectingTimer(stationId)
  connectingStationIds.delete(stationId)
}

export const useStreamingPlayback = () => {
  const { t } = useI18n()

  const ownedStationIds = new Set<string>()

  const isConnecting = (station: RadioStation): boolean => connectingStationIds.has(station.id)

  const isActive = (station: RadioStation): boolean => station.playback_state === 'Playing'

  const isMixedContent = (station: RadioStation): boolean =>
    isStreamBlockedByMixedContent(station.url, window.location.protocol)

  const hasMixedContentError = (station: RadioStation): boolean => mixedContentStationId.value === station.id

  const reportMixedContent = (station: RadioStation) => {
    currentStation.value = station
    mixedContentErrorKey.value = MIXED_CONTENT_ERROR_KEY
    mixedContentStationId.value = station.id
  }

  const clearError = () => {
    mixedContentErrorKey.value = null
    mixedContentStationId.value = null
    radioStationStore.clearPlaybackError()
  }

  const cutPlayback = async (): Promise<void> => {
    await playback('radio').stop()
  }

  const scheduleConnectingWatchdog = (station: RadioStation) => {
    clearConnectingTimer(station.id)

    const timer = setTimeout(() => {
      connectingTimers.delete(station.id)

      if (!connectingStationIds.has(station.id)) {
        return
      }

      removeConnectingStation(station.id)
      ownedStationIds.delete(station.id)

      if (radioStationStore.current?.id === station.id) {
        radioStationStore.reportPlaybackError('network')
        cutPlayback()
      }
    }, CONNECTING_TIMEOUT)

    connectingTimers.set(station.id, timer)
  }

  const play = async (station: RadioStation): Promise<void> => {
    currentStation.value = station
    mixedContentErrorKey.value = null
    mixedContentStationId.value = null

    if (isMixedContent(station)) {
      reportMixedContent(station)

      return
    }

    connectingStationIds.add(station.id)
    ownedStationIds.add(station.id)
    scheduleConnectingWatchdog(station)

    try {
      await playback('radio').play(station)
    } finally {
      ownedStationIds.delete(station.id)
      removeConnectingStation(station.id)
    }
  }

  const stop = async (): Promise<void> => {
    await cutPlayback()
    clearError()
  }

  const playbackError = computed<RadioPlaybackErrorCode | null>(() => radioStationStore.state.playbackError)

  const error = computed<StreamingPlaybackError | null>(() => {
    if (mixedContentErrorKey.value) {
      return { key: mixedContentErrorKey.value, canRetry: false }
    }

    if (!playbackError.value) {
      return null
    }

    return {
      key: PLAYBACK_ERROR_KEYS[playbackError.value],
      canRetry: RETRYABLE_ERROR_CODES.includes(playbackError.value),
    }
  })

  const retry = async (): Promise<void> => {
    const station = currentStation.value ?? radioStationStore.current

    if (!error.value?.canRetry || !station) {
      return
    }

    await cutPlayback()
    await play(station)
  }

  const trackLabel = (station: RadioStation): string => {
    if (isConnecting(station)) {
      return t('radio.connecting')
    }

    if (!isActive(station)) {
      return ''
    }

    return radioStationStore.nowPlaying.value ?? t('radio.live')
  }

  const trackTitle = (station: RadioStation): string => {
    if (!isActive(station)) {
      return ''
    }

    return radioStationStore.nowPlaying.value ?? t('radio.now_playing_unavailable')
  }

  onScopeDispose(() => {
    ownedStationIds.forEach(stationId => {
      clearConnectingTimer(stationId)
      connectingStationIds.delete(stationId)
    })

    ownedStationIds.clear()
  })

  return {
    clearError,
    connectingStationIds,
    currentStation,
    error,
    hasMixedContentError,
    isActive,
    isConnecting,
    isMixedContent,
    play,
    reportMixedContent,
    retry,
    stop,
    trackLabel,
    trackTitle,
  }
}
