import { describe, expect, it, vi } from 'vite-plus/test'
import { defineComponent } from 'vue'
import { createHarness } from '@/__tests__/TestHarness'
import { radioStationStore } from '@/stores/radioStationStore'

const playMock = vi.fn().mockResolvedValue(undefined)
const stopMock = vi.fn().mockResolvedValue(undefined)

vi.mock('@/services/playbackManager', () => ({
  playback: () => ({ play: playMock, stop: stopMock }),
}))

import { useStreamingPlayback } from './useStreamingPlayback'

describe('useStreamingPlayback', () => {
  const h = createHarness({
    beforeEach: () => {
      radioStationStore.state.stations = []
      radioStationStore.clearPlaybackError()
      playMock.mockReset().mockResolvedValue(undefined)
      stopMock.mockClear()
    },
    afterEach: () => vi.useRealTimers(),
  })

  const renderPlayback = () => {
    let streamingPlayback!: ReturnType<typeof useStreamingPlayback>

    h.render(
      defineComponent({
        setup: () => {
          streamingPlayback = useStreamingPlayback()
        },
        template: '<div />',
      }),
    )

    return streamingPlayback
  }

  it('stops reporting the station as connecting and reports a network error when playback times out', async () => {
    vi.useFakeTimers()
    playMock.mockReturnValueOnce(new Promise(() => {}))

    const station = radioStationStore.sync([h.factory('radio-station').make({ url: 'https://station.test/live' })])[0]
    station.playback_state = 'Playing'

    const streamingPlayback = renderPlayback()

    streamingPlayback.play(station)

    expect(streamingPlayback.isConnecting(station)).toBe(true)

    await vi.advanceTimersByTimeAsync(15_000)

    expect(streamingPlayback.isConnecting(station)).toBe(false)
    expect(radioStationStore.state.playbackError).toBe('network')
    expect(stopMock).toHaveBeenCalled()
  })

  it('clears the reported error when the user stops playback', async () => {
    const station = radioStationStore.sync([h.factory('radio-station').make({ url: 'https://station.test/live' })])[0]
    station.playback_state = 'Playing'
    radioStationStore.reportPlaybackError('network')

    const streamingPlayback = renderPlayback()

    await streamingPlayback.stop()

    expect(stopMock).toHaveBeenCalled()
    expect(radioStationStore.state.playbackError).toBeNull()
  })

  it('retries the paused station after the connecting watchdog reports a network error', async () => {
    vi.useFakeTimers()
    playMock.mockReturnValueOnce(new Promise(() => {}))

    const station = radioStationStore.sync([h.factory('radio-station').make({ url: 'https://station.test/live' })])[0]
    station.playback_state = 'Playing'

    const streamingPlayback = renderPlayback()

    streamingPlayback.play(station)
    await vi.advanceTimersByTimeAsync(15_000)

    station.playback_state = 'Paused'

    await streamingPlayback.retry()

    expect(stopMock).toHaveBeenCalled()
    expect(playMock).toHaveBeenCalledTimes(2)
  })
})
