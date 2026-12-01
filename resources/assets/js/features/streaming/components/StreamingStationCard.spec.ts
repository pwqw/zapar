/**
 * @vitest-environment jsdom
 * @vitest-environment-options {"url": "https://test/"}
 */

import { fireEvent, screen } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { radioStationStore } from '@/stores/radioStationStore'
import en from '@/features/streaming/locales/en.json'
import centralEn from '@/locales/en.json'

const playMock = vi.fn().mockResolvedValue(undefined)
const stopMock = vi.fn().mockResolvedValue(undefined)

vi.mock('@/services/playbackManager', () => ({
  playback: () => ({ play: playMock, stop: stopMock }),
}))

import Component from './StreamingStationCard.vue'

interface RenderOptions {
  name?: string
  url?: string
  playbackState?: RadioStation['playback_state']
}

describe('streamingStationCard.vue', () => {
  const h = createHarness({
    beforeEach: () => {
      radioStationStore.state.stations = []
      radioStationStore.clearPlaybackError()
      radioStationStore.nowPlaying.value = null
      playMock.mockClear()
      stopMock.mockClear()
    },
  })

  const renderComponent = (options: RenderOptions = {}) => {
    const [station] = radioStationStore.sync([
      h.factory('radio-station').make({
        name: options.name ?? 'Insecure Radio',
        url: options.url ?? 'http://insecure.radio/stream',
      }),
    ])

    station.playback_state = options.playbackState ?? 'Stopped'

    h.render(Component, {
      props: { station },
      global: {
        stubs: {
          FavoriteButton: h.stub('favorite-button', true),
        },
      },
    })

    return station
  }

  it('blocks mixed-content playback from the thumbnail', async () => {
    renderComponent()

    await h.user.click(screen.getByTestId('radio-station-card-thumbnail'))

    expect(playMock).not.toHaveBeenCalled()
    expect(screen.getByRole('alert').textContent).toBe(en.radio.error.mixed_content)
  })

  it('blocks mixed-content playback from a double click on the card body', async () => {
    renderComponent()

    fireEvent.dblClick(screen.getByTestId('artist-album-card'))
    await h.tick()

    expect(playMock).not.toHaveBeenCalled()
    expect(screen.getByRole('alert').textContent).toBe(en.radio.error.mixed_content)
  })

  it('shows the current track and falls back to live stream', async () => {
    renderComponent({ url: 'https://secure.radio/stream', playbackState: 'Playing' })

    radioStationStore.nowPlaying.value = 'Nightwave - Skyline'
    await h.tick()

    expect(screen.getByText('Nightwave - Skyline').getAttribute('title')).toBe('Nightwave - Skyline')

    radioStationStore.nowPlaying.value = null
    await h.tick()

    const liveStatus = screen.getByText(en.radio.live)

    expect(liveStatus.getAttribute('title')).toBe(en.radio.now_playing_unavailable)
    expect(liveStatus.getAttribute('aria-live')).toBe('polite')
  })

  it('names the play and stop control and exposes its pressed state', async () => {
    const name = 'Secure Radio'
    const station = renderComponent({ name, url: 'https://secure.radio/stream' })

    const playButton = screen.getByRole('button', { name: `${centralEn.radio.play} ${name}`, pressed: false })
    expect(playButton.getAttribute('aria-pressed')).toBe('false')

    await h.user.click(playButton)
    expect(playMock).toHaveBeenCalled()

    station.playback_state = 'Playing'
    await h.tick()

    const stopButton = screen.getByRole('button', { name: `${centralEn.radio.stop} ${name}`, pressed: true })
    expect(stopButton.getAttribute('aria-pressed')).toBe('true')

    await h.user.click(stopButton)
    expect(stopMock).toHaveBeenCalled()
  })

  it('blocks mixed content from the play button', async () => {
    const name = 'Insecure Radio'
    renderComponent({ name })

    await h.user.click(screen.getByRole('button', { name: `${centralEn.radio.play} ${name}`, pressed: false }))

    expect(playMock).not.toHaveBeenCalled()
    expect(screen.getByRole('alert').textContent).toBe(en.radio.error.mixed_content)
  })
})
