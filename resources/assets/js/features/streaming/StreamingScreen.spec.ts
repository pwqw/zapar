import { screen, waitFor, within } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { assertOpenModal } from '@/__tests__/assertions'
import AddRadioStationForm from '@/components/radio/AddRadioStationForm.vue'
import { preferenceStore as preferences } from '@/stores/preferenceStore'
import { radioStationStore } from '@/stores/radioStationStore'
import centralEn from '@/locales/en.json'
import en from '@/features/streaming/locales/en.json'

const playMock = vi.fn().mockResolvedValue(undefined)
const stopMock = vi.fn().mockResolvedValue(undefined)
const openModalMock = vi.fn()

vi.mock('@/services/playbackManager', () => ({
  playback: () => ({ play: playMock, stop: stopMock }),
}))

vi.mock('@/composables/useModal', () => ({
  useModal: () => ({
    openModal: openModalMock,
  }),
}))

import Component from './StreamingScreen.vue'

describe('streamingScreen.vue', () => {
  const h = createHarness({
    beforeEach: () => {
      h.actingAsUser()
      radioStationStore.state.stations = []
      radioStationStore.clearPlaybackError()
      radioStationStore.stopPolling()
      playMock.mockClear()
      stopMock.mockClear()
      openModalMock.mockClear()
      preferences.temporary.radio_stations_view_mode = 'grid'
      preferences.temporary.radio_stations_favorites_only = false
      h.mock(radioStationStore, 'fetchAll', () => [])
    },
  })

  const renderComponent = () =>
    h.render(Component, {
      global: {
        stubs: {
          StreamingStationCard: h.stub('streaming-station-card'),
        },
      },
    })

  const reportPlaybackError = async (code: RadioPlaybackErrorCode) => {
    radioStationStore.reportPlaybackError(code)
    renderComponent()

    return await waitFor(() => screen.getByRole('alert'))
  }

  it('shows the list skeleton while stations load', async () => {
    h.mock(radioStationStore, 'fetchAll', () => new Promise<RadioStation[]>(() => {}))

    renderComponent()

    await h.tick()

    const status = screen.getByRole('status')

    expect(status.getAttribute('aria-busy')).toBe('true')
    expect(status.getAttribute('aria-label')).toBe(centralEn.ui.loading)
  })

  it('offers an empty state with the add action', async () => {
    renderComponent()

    await h.tick(2)

    const emptyState = screen.getByTestId('screen-empty-state')

    expect(emptyState.textContent).toContain(en.radio.empty.title)
    expect(emptyState.textContent).toContain(en.radio.empty.hint)

    await h.user.click(within(emptyState).getByRole('button', { name: en.radio.empty.action }))

    await assertOpenModal(openModalMock, AddRadioStationForm)
  })

  it('names the empty state with a level-two heading', async () => {
    renderComponent()

    await h.tick(2)

    expect(screen.getByRole('heading', { level: 2, name: en.radio.empty.title })).toBeTruthy()
  })

  it('does not ask guests to add a station they cannot add', async () => {
    h.actingAsUser(h.factory('user').state('current').make({ role: 'guest' }) as CurrentUser)

    renderComponent()

    await h.tick(2)

    const emptyState = screen.getByTestId('screen-empty-state')

    expect(emptyState.textContent).toContain(en.radio.empty.title)
    expect(emptyState.textContent).not.toContain(en.radio.empty.hint)
    expect(within(emptyState).queryByRole('button')).toBeNull()
  })

  it('shows a retryable network error and retries the station', async () => {
    const station = radioStationStore.sync([h.factory('radio-station').make({ name: 'Nightwave' })])[0]
    station.playback_state = 'Playing'

    const alert = await reportPlaybackError('network')

    expect(alert.textContent).toContain(en.radio.error.play_failed)

    await h.user.click(screen.getByRole('button', { name: en.radio.error.retry }))

    expect(playMock).toHaveBeenCalled()
  })

  it('shows the specific unsupported-format message', async () => {
    const alert = await reportPlaybackError('unsupported-format')

    expect(alert.textContent).toContain(en.radio.error.format_unsupported)
  })

  it('offers a retry when the format is unsupported', async () => {
    const station = radioStationStore.sync([h.factory('radio-station').make({ name: 'Nightwave' })])[0]
    station.playback_state = 'Playing'

    const alert = await reportPlaybackError('unsupported-format')

    await h.user.click(within(alert).getByRole('button', { name: en.radio.error.retry }))

    expect(stopMock).toHaveBeenCalled()
    expect(playMock).toHaveBeenCalled()
  })

  it('shows the changed-server message without a retry', async () => {
    const alert = await reportPlaybackError('host-changed')

    expect(alert.textContent).toContain(en.radio.error.changed_server)
    expect(within(alert).queryByRole('button', { name: en.radio.error.retry })).toBeNull()
  })
})
