import { describe, expect, it } from 'vite-plus/test'
import { nextTick } from 'vue'
import { createHarness } from '@/__tests__/TestHarness'
import { radioStationStore } from '@/stores/radioStationStore'
import { socketService } from '@/services/socketService'
import { audioService } from '@/services/audioService'
import { signedUrlService } from '@/services/signedUrlService'
import { playbackSpeedService } from '@/services/playbackSpeedService'
import { volumeManager } from '@/services/volumeManager'
import { playbackService } from '@/services/RadioPlaybackService'

describe('playbackService', () => {
  const h = createHarness({
    beforeEach: () => {
      h.createAudioPlayer()
      playbackService.activate()

      radioStationStore.state.stations = []
      radioStationStore.clearPlaybackError()
      Object.defineProperty(playbackService.media, 'error', { configurable: true, value: null })
      playbackService.media.removeAttribute('src')
    },
  })

  const playStation = async (overrides: Partial<RadioStation> = {}) => {
    const station = h.factory('radio-station').make({ playback_state: 'Stopped', ...overrides })
    radioStationStore.state.stations = [station]

    const playMock = h.mock(playbackService.media, 'play').mockResolvedValue(undefined)
    const broadcastMock = h.mock(socketService, 'broadcast')
    const startPollingMock = h.mock(radioStationStore, 'startPolling')

    await playbackService.play(station)

    return { station, playMock, broadcastMock, startPollingMock }
  }

  it('only initializes once', () => {
    const media = playbackService.media
    playbackService.activate(document.createElement('audio'))
    expect(playbackService.media).toBe(media)
  })

  it('plays a radio station', async () => {
    const currentStation = h.factory('radio-station').make()
    currentStation.playback_state = 'Playing'

    const station = h
      .factory('radio-station')
      .make({ playback_state: 'Stopped', url: 'https://station.com/stream.mp3' })
    radioStationStore.state.stations = [currentStation, station]

    const playMock = h.mock(playbackService.media, 'play').mockResolvedValue(undefined)
    const broadcastMock = h.mock(socketService, 'broadcast')
    const startPollingMock = h.mock(radioStationStore, 'startPolling')

    await playbackService.play(station)

    expect(playMock).toHaveBeenCalled()
    expect(playbackService.media.src).toBe('https://station.com/stream.mp3')
    expect(currentStation.playback_state).toBe('Stopped')
    expect(station.playback_state).toBe('Playing')
    expect(broadcastMock).toHaveBeenCalledWith('SOCKET_STREAMABLE', station)
    expect(startPollingMock).toHaveBeenCalledWith(station)
  })

  it('streams the station URL directly without the signed URL endpoint', async () => {
    const signedUrlFetchMock = h.mock(signedUrlService, 'fetch')

    const { station, playMock } = await playStation({ url: 'https://station.com/live.aac' })

    expect(playMock).toHaveBeenCalled()
    expect(playbackService.media.src).toBe(station.url)
    expect(signedUrlFetchMock).not.toHaveBeenCalled()
  })

  it('plays through a dedicated element instead of the queue player', async () => {
    const queuePlayer = document.querySelector<HTMLMediaElement>('#audio-player')!

    expect(playbackService.media).not.toBe(queuePlayer)
    expect(playbackService.activate(queuePlayer).media).not.toBe(queuePlayer)
    expect(queuePlayer.contains(playbackService.media)).toBe(false)
    expect(document.body.contains(playbackService.media)).toBe(false)

    const { playMock } = await playStation({ url: 'https://station.com/live.aac' })

    expect(playMock).toHaveBeenCalled()
    expect((queuePlayer as HTMLAudioElement).src).toBe('')
  })

  it('leaves the media graph alone', async () => {
    const routeElementMock = h.mock(audioService, 'routeElement')

    await playStation({ url: 'https://station.com/live.aac' })

    expect(routeElementMock).not.toHaveBeenCalled()
  })

  it('streams without CORS, referrer or preloading', () => {
    const element = playbackService.media

    expect(element.hasAttribute('crossorigin')).toBe(false)
    expect(element.crossOrigin).toBeNull()
    // jsdom does not implement the IDL `referrerPolicy` on media elements; the attribute is the observable contract.
    expect(element.getAttribute('referrerpolicy')).toBe('no-referrer')
    expect(element.preload).toBe('none')
  })

  it('applies the volume preference to the dedicated element', async () => {
    volumeManager.volume.value = 6
    await nextTick()

    expect(playbackService.media.volume).toBe(0.6)

    volumeManager.volume.value = 0
    await nextTick()

    expect(playbackService.media.volume).toBe(0)
  })

  it('publishes the station to the media session when playing', async () => {
    const { station } = await playStation({ name: 'Nightwave', url: 'https://station.com/live.aac' })

    expect(navigator.mediaSession.metadata!.title).toBe('Nightwave')
    expect(navigator.mediaSession.metadata!.artwork).toHaveLength(8)
    expect(navigator.mediaSession.metadata!.artwork![0].src).toBe(station.logo)
    expect(navigator.mediaSession.playbackState).toBe('playing')
  })

  it('does not start a station that was stopped while it was loading', async () => {
    const station = h.factory('radio-station').make({ playback_state: 'Stopped' })
    radioStationStore.state.stations = [station]
    let resolveSourceUrl: (url: string) => void = () => {}
    h.mock(radioStationStore, 'resolveSourceUrl').mockReturnValue(new Promise(resolve => (resolveSourceUrl = resolve)))
    const playMock = h.mock(playbackService.media, 'play')
    h.mock(radioStationStore, 'stopPolling')

    const playing = playbackService.play(station)
    await playbackService.stop()
    resolveSourceUrl('https://station.com/stream.mp3')
    await playing

    expect(playMock).not.toHaveBeenCalled()
    expect(station.playback_state).toBe('Paused')
  })

  it('takes over the media keys whenever it becomes active', async () => {
    let pauseHandler: (() => void) | undefined
    h.mock(navigator.mediaSession, 'setActionHandler').mockImplementation((action: MediaSessionAction, handler) => {
      if (action === 'pause') {
        pauseHandler = handler
      }
    })
    const pauseMock = h.mock(playbackService, 'pause')

    playbackService.activate()
    pauseHandler!()

    expect(pauseMock).toHaveBeenCalled()
  })

  it('pauses a radio station playback', async () => {
    const currentStation = h.factory('radio-station').make()
    currentStation.playback_state = 'Playing'
    radioStationStore.state.stations = [currentStation]

    const pauseMock = h.mock(playbackService.media, 'pause')
    const broadcastMock = h.mock(socketService, 'broadcast')
    const stopPollingMock = h.mock(radioStationStore, 'stopPolling')
    await playbackService.stop()

    expect(stopPollingMock).toHaveBeenCalled()
    expect(pauseMock).toHaveBeenCalled()
    expect(playbackService.media.src).toBe('')
    expect(currentStation.playback_state).toBe('Paused')
    expect(broadcastMock).toHaveBeenCalledWith('SOCKET_STREAMABLE', currentStation)
  })

  it('stops showing a station as playing when its stream URL cannot be resolved', async () => {
    const station = h.factory('radio-station').make({ playback_state: 'Stopped' })
    radioStationStore.state.stations = [station]
    h.mock(radioStationStore, 'resolveSourceUrl').mockRejectedValue(new Error('offline'))
    const playMock = h.mock(playbackService.media, 'play')

    await playbackService.play(station)

    expect(playMock).not.toHaveBeenCalled()
    expect(station.playback_state).toBe('Stopped')
  })

  it('reports an unsupported format instead of falling back', async () => {
    const station = h.factory('radio-station').make({ playback_state: 'Stopped' })
    radioStationStore.state.stations = [station]
    h.mock(playbackService.media, 'play').mockRejectedValue(new Error('unsupported'))
    Object.defineProperty(playbackService.media, 'error', { configurable: true, value: { code: 4 } })
    h.mock(socketService, 'broadcast')

    await playbackService.play(station)

    expect(radioStationStore.state.playbackError).toBe('unsupported-format')
    expect(station.playback_state).toBe('Stopped')
    expect(playbackService.media.getAttribute('src')).toBeNull()
  })

  it('refuses to play a station whose host has changed', async () => {
    const playMock = h.mock(playbackService.media, 'play')

    const { station } = await playStation({
      url: 'https://old.example.com/live.aac',
      stream_origins: ['https://new.example.com'],
    })

    expect(playMock).not.toHaveBeenCalled()
    expect(radioStationStore.state.playbackError).toBe('host-changed')
    expect(station.playback_state).toBe('Stopped')
    expect(playbackService.media.getAttribute('src')).toBeNull()
  })

  it('plays a legacy station that has no recorded origins', async () => {
    const { station, playMock } = await playStation({ url: 'https://station.com/live.aac' })

    expect(playMock).toHaveBeenCalled()
    expect(radioStationStore.state.playbackError).toBeNull()
    expect(playbackService.media.src).toBe(station.url)
  })

  it('does not apply the user playback speed to the radio element', async () => {
    const applyToMediaMock = h.mock(playbackSpeedService, 'applyToMedia')

    await playStation({ url: 'https://station.com/live.aac' })

    expect(applyToMediaMock).not.toHaveBeenCalled()
  })
})
