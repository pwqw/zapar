import { screen } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import Router from '@/router'
import { radioStationStore } from '@/stores/radioStationStore'
import en from '@/features/streaming/locales/en.json'

const playMock = vi.fn().mockResolvedValue(undefined)
const stopMock = vi.fn().mockResolvedValue(undefined)

vi.mock('@/services/playbackManager', () => ({
  playback: () => ({ play: playMock, stop: stopMock }),
}))

import Component from './StreamingBar.vue'

describe('streamingBar.vue', () => {
  const h = createHarness({
    beforeEach: () => {
      radioStationStore.state.stations = []
      radioStationStore.clearPlaybackError()
      radioStationStore.nowPlaying.value = null
      playMock.mockClear()
      stopMock.mockClear()
    },
  })

  const addPlayingStation = (overrides: Partial<RadioStation> = {}) => {
    const [station] = radioStationStore.sync([h.factory('radio-station').make(overrides)])
    station.playback_state = 'Playing'

    return station
  }

  it('hides on the streaming screen', () => {
    addPlayingStation()
    h.router.activateRoute({ path: '/radio/stations', screen: 'Streaming.Index' })

    h.render(Component)

    expect(screen.queryByRole('region', { name: 'Streaming' })).toBeNull()
  })

  it('shows the playing station outside the streaming screen', () => {
    addPlayingStation({ name: 'Nightwave' })
    h.router.activateRoute({ path: '/albums', screen: 'Albums' })

    h.render(Component)

    expect(screen.getByRole('region', { name: 'Streaming' })).toBeTruthy()
    expect(screen.getByText('Nightwave')).toBeTruthy()
    expect(screen.getByText('Live stream')).toBeTruthy()
  })

  it('stops playback and hides the bar once the station is paused', async () => {
    const station = addPlayingStation({ name: 'Nightwave' })
    h.router.activateRoute({ path: '/albums', screen: 'Albums' })
    h.render(Component)

    screen.getByRole('region', { name: 'Streaming' })

    await h.user.click(screen.getByRole('button', { name: 'Stop' }))

    expect(stopMock).toHaveBeenCalled()

    station.playback_state = 'Paused'
    await h.tick()

    expect(screen.queryByRole('region', { name: 'Streaming' })).toBeNull()
  })

  it('keeps the bar visible with a retryable error when the station is paused', () => {
    const station = addPlayingStation({ name: 'Nightwave' })
    station.playback_state = 'Paused'
    radioStationStore.reportPlaybackError('network')
    h.router.activateRoute({ path: '/albums', screen: 'Albums' })

    h.render(Component)

    screen.getByRole('region', { name: 'Streaming' })
    expect(screen.getByRole('alert').textContent).toBe('This station could not be played.')
    screen.getByRole('button', { name: 'Try again' })
  })

  it('offers a retry when the format is unsupported', () => {
    const station = addPlayingStation({ name: 'Nightwave' })
    station.playback_state = 'Paused'
    radioStationStore.reportPlaybackError('unsupported-format')
    h.router.activateRoute({ path: '/albums', screen: 'Albums' })

    h.render(Component)

    expect(screen.getByRole('alert').textContent).toBe(en.radio.error.format_unsupported)
    screen.getByRole('button', { name: en.radio.error.retry })
  })

  it('clears the error and hides the bar when the user stops playback', async () => {
    const station = addPlayingStation({ name: 'Nightwave' })
    station.playback_state = 'Paused'
    radioStationStore.reportPlaybackError('network')
    h.router.activateRoute({ path: '/albums', screen: 'Albums' })
    h.render(Component)

    screen.getByRole('alert')

    await h.user.click(screen.getByRole('button', { name: 'Stop' }))

    expect(stopMock).toHaveBeenCalled()
    expect(radioStationStore.state.playbackError).toBeNull()

    await h.tick()

    expect(screen.queryByRole('region', { name: 'Streaming' })).toBeNull()
  })

  it('shows the current track from ICY metadata', () => {
    addPlayingStation({ name: 'Nightwave' })
    radioStationStore.nowPlaying.value = 'Nightwave - Skyline'
    h.router.activateRoute({ path: '/albums', screen: 'Albums' })

    h.render(Component)

    const status = screen.getByText('Nightwave - Skyline')

    expect(status.getAttribute('title')).toBe('Nightwave - Skyline')
    expect(status.getAttribute('aria-live')).toBe('polite')
  })

  it('opens the player from the bar', async () => {
    addPlayingStation({ name: 'Nightwave' })
    h.router.activateRoute({ path: '/albums', screen: 'Albums' })
    const goMock = h.mock(Router, 'go')

    h.render(Component)

    await h.user.click(screen.getByRole('button', { name: en.radio.open_player }))

    expect(goMock).toHaveBeenCalledWith(Router.url('radio-stations.index'))
  })
})
