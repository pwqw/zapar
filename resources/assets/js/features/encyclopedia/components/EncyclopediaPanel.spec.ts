import { describe, expect, it } from 'vite-plus/test'
import { screen, waitFor } from '@testing-library/vue'
import { defineComponent, h as createElement, type PropType } from 'vue'
import { createHarness } from '@/__tests__/TestHarness'
import { DialogBoxStub, MessageToasterStub } from '@/__tests__/stubs'
import { encyclopediaPanelService } from '../services/encyclopediaPanelService'
import type { EncyclopediaEntry, EncyclopediaPanelPayload } from '../types'
import AlbumEncyclopediaPanel from './AlbumEncyclopediaPanel.vue'
import ArtistEncyclopediaPanel from './ArtistEncyclopediaPanel.vue'

const AlbumTrackListStub = defineComponent({
  props: { tracks: { type: Array as PropType<AlbumTrack[]>, required: true } },
  setup(props) {
    return () =>
      createElement(
        'ul',
        { 'data-testid': 'album-track-list' },
        props.tracks.map(track => createElement('li', { key: track.title }, track.title)),
      )
  },
})

const buildPayload = (overrides: Partial<EncyclopediaPanelPayload> = {}): EncyclopediaPanelPayload => ({
  own_description: null,
  eligible: true,
  provider_configured: true,
  can_manage: true,
  entry: null,
  status: 'ok',
  ...overrides,
})

const buildEntry = (overrides: Partial<EncyclopediaEntry> = {}): EncyclopediaEntry => ({
  text: 'Provider biography',
  source_url: 'https://example.com/artist',
  source_name: 'Last.fm',
  provider: 'lastfm',
  image_url: null,
  tracks: [],
  fetched_at: '2026-11-28T00:00:00Z',
  ...overrides,
})

const deferred = <T>() => {
  let resolve!: (value: T) => void

  const promise = new Promise<T>(promiseResolve => {
    resolve = promiseResolve
  })

  return { promise, resolve }
}

describe('encyclopediaPanel', () => {
  const h = createHarness()

  it('renders the own description without asking the provider', async () => {
    const artist = h.factory('artist').make({ description: 'Local biography' })
    const fetchMock = h.mock(encyclopediaPanelService, 'fetchFor').mockResolvedValue(buildPayload())
    const loadMock = h.mock(encyclopediaPanelService, 'load')

    h.render(ArtistEncyclopediaPanel, { props: { artist } })

    screen.getByText('Local biography')
    expect(loadMock).not.toHaveBeenCalled()

    await waitFor(() => expect(fetchMock).toHaveBeenCalledWith(artist))
  })

  it.each<[string, EncyclopediaPanelPayload, boolean]>([
    ['allowed and available', buildPayload(), true],
    ['not eligible', buildPayload({ eligible: false }), false],
    ['without a provider', buildPayload({ provider_configured: false }), false],
    ['not allowed', buildPayload({ can_manage: false }), false],
  ])('shows the load action when %s', async (_label, response, expected) => {
    h.mock(encyclopediaPanelService, 'fetchFor').mockResolvedValue(response)

    const { emitted } = h.render(ArtistEncyclopediaPanel, { props: { artist: h.factory('artist').make() } })

    if (expected) {
      await screen.findByRole('button', { name: 'Load information' })
      expect(emitted().empty).toBeUndefined()
    } else {
      await waitFor(() => expect(emitted().empty).toHaveLength(1))
      expect(screen.queryByRole('button', { name: 'Load information' })).toBeNull()
    }
  })

  it('shows the loading state and then the provider text, source and tracks', async () => {
    const album = h.factory('album').make()
    const deferredLoad = deferred<EncyclopediaPanelPayload>()

    h.mock(encyclopediaPanelService, 'fetchFor').mockResolvedValue(buildPayload())
    h.mock(encyclopediaPanelService, 'load').mockReturnValue(deferredLoad.promise)

    h.render(AlbumEncyclopediaPanel, {
      props: { album },
      global: { stubs: { AlbumTrackList: AlbumTrackListStub } },
    })

    await h.user.click(await screen.findByRole('button', { name: 'Load information' }))

    screen.getByText('Loading information…')
    expect(screen.getByTestId('encyclopedia-panel').getAttribute('aria-busy')).toBe('true')

    deferredLoad.resolve(
      buildPayload({
        entry: buildEntry({
          text: 'Provider album wiki',
          tracks: [
            { title: 'Opening Track', duration: 215 },
            { title: 'Closing Track', duration: 320 },
          ],
        }),
      }),
    )

    await screen.findByText('Provider album wiki')
    screen.getByRole('link', { name: /Source: Last\.fm/ })
    screen.getByText('Opening Track')
    screen.getByText('Closing Track')
    expect(screen.getByTestId('encyclopedia-panel').getAttribute('aria-busy')).toBe('false')
  })

  it('shows an error and retries the load', async () => {
    const artist = h.factory('artist').make()

    h.mock(encyclopediaPanelService, 'fetchFor').mockResolvedValue(buildPayload())
    const loadMock = h
      .mock(encyclopediaPanelService, 'load')
      .mockRejectedValueOnce(new Error('network'))
      .mockResolvedValueOnce(buildPayload({ entry: buildEntry() }))

    h.render(ArtistEncyclopediaPanel, { props: { artist } })

    await h.user.click(await screen.findByRole('button', { name: 'Load information' }))

    await screen.findByText("We couldn't load the information.")
    expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Try again' }))

    await h.user.click(screen.getByRole('button', { name: 'Try again' }))

    await screen.findByText('Provider biography')
    expect(loadMock).toHaveBeenCalledTimes(2)
  })

  it('shows a specific message when the provider has no results', async () => {
    const artist = h.factory('artist').make()

    h.mock(encyclopediaPanelService, 'fetchFor').mockResolvedValue(buildPayload())
    h.mock(encyclopediaPanelService, 'load').mockResolvedValue(buildPayload({ status: 'no_results' }))

    h.render(ArtistEncyclopediaPanel, { props: { artist } })

    await h.user.click(await screen.findByRole('button', { name: 'Load information' }))

    await screen.findByText("We couldn't find information for this artist.")
    screen.getByRole('button', { name: 'Try again' })
  })

  it('does not clear the data when the confirmation is cancelled', async () => {
    const artist = h.factory('artist').make()

    h.mock(encyclopediaPanelService, 'fetchFor').mockResolvedValue(
      buildPayload({ entry: buildEntry({ text: 'Provider biography' }) }),
    )

    const confirmMock = h.mock(DialogBoxStub.value, 'confirm').mockResolvedValue(false)
    const clearMock = h.mock(encyclopediaPanelService, 'clear')

    h.render(ArtistEncyclopediaPanel, { props: { artist } })

    await h.user.click(await screen.findByRole('button', { name: 'Clear encyclopedia data' }))

    expect(confirmMock).toHaveBeenCalledWith(expect.any(String), 'Clear encyclopedia data?')
    expect(clearMock).not.toHaveBeenCalled()
    screen.getByText('Provider biography')
  })

  it('clears the data after confirmation and returns to the load action', async () => {
    const artist = h.factory('artist').make()
    let fetchCount = 0

    h.mock(encyclopediaPanelService, 'fetchFor').mockImplementation(() =>
      Promise.resolve(fetchCount++ === 0 ? buildPayload({ entry: buildEntry() }) : buildPayload()),
    )

    h.mock(DialogBoxStub.value, 'confirm').mockResolvedValue(true)

    const clearMock = h.mock(encyclopediaPanelService, 'clear').mockResolvedValue(undefined)
    const successMock = h.mock(MessageToasterStub.value, 'success')

    h.render(ArtistEncyclopediaPanel, { props: { artist } })

    await h.user.click(await screen.findByRole('button', { name: 'Clear encyclopedia data' }))

    await waitFor(() => expect(clearMock).toHaveBeenCalledWith(artist))
    await screen.findByRole('button', { name: 'Load information' })

    expect(successMock).toHaveBeenCalledWith('Encyclopedia data cleared.')
    expect(screen.queryByText('Provider biography')).toBeNull()
  })

  it('shows stored data without actions when the user cannot manage it', async () => {
    const artist = h.factory('artist').make()

    h.mock(encyclopediaPanelService, 'fetchFor').mockResolvedValue(
      buildPayload({ can_manage: false, entry: buildEntry({ text: 'Provider biography' }) }),
    )

    h.render(ArtistEncyclopediaPanel, { props: { artist } })

    await screen.findByText('Provider biography')
    expect(screen.queryByRole('button', { name: 'Load information' })).toBeNull()
    expect(screen.queryByRole('button', { name: 'Clear encyclopedia data' })).toBeNull()
  })

  it('exposes busy and expanded states to assistive technology', async () => {
    const artist = h.factory('artist').make({ description: 'A long biography. '.repeat(20) })
    const deferredFetch = deferred<EncyclopediaPanelPayload>()

    h.mock(encyclopediaPanelService, 'fetchFor').mockReturnValue(deferredFetch.promise)

    h.render(ArtistEncyclopediaPanel, { props: { artist, mode: 'aside' } })

    expect(screen.getByTestId('encyclopedia-panel').getAttribute('aria-busy')).toBe('true')

    deferredFetch.resolve(buildPayload())

    await waitFor(() => expect(screen.getByTestId('encyclopedia-panel').getAttribute('aria-busy')).toBe('false'))

    const showMore = screen.getByRole('button', { name: 'Show more' })
    expect(showMore.getAttribute('aria-expanded')).toBe('false')

    await h.user.click(showMore)

    expect(screen.getByRole('button', { name: 'Show less' }).getAttribute('aria-expanded')).toBe('true')
  })
})
