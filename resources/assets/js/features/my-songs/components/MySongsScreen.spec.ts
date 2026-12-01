import { screen, waitFor } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { defineComponent } from 'vue'
import type { Ref } from 'vue'
import { createHarness } from '@/__tests__/TestHarness'
import { PlayablesKey } from '@/config/symbols'
import { requireInjection } from '@/utils/helpers'
import { queueStore } from '@/stores/queueStore'
import { userStore } from '@/stores/userStore'
import { playbackService } from '@/services/QueuePlaybackService'
import { mySongsService } from '@/features/my-songs/services/mySongs'
import Component from './MySongsScreen.vue'

const page = (songs: Song[], nextCursor: string | null = null): CursorPaginatorResource<Song> => ({
  data: songs,
  meta: {
    path: 'my-songs',
    per_page: 50,
    next_cursor: nextCursor,
    prev_cursor: null,
  },
})

const SongListStub = defineComponent({
  emits: ['sort', 'scrolled-to-end'],
  setup() {
    const [playables] = requireInjection<[Ref<Playable[]>]>(PlayablesKey)

    return { playables }
  },
  template: `
    <div>
      <div data-testid="song-list">{{ playables.length }}</div>
      <button data-testid="sort-list" @click="$emit('sort', 'artist_name', 'desc')" />
      <button data-testid="scroll-end" @click="$emit('scrolled-to-end')" />
    </div>
  `,
})

describe('mySongsScreen.vue', () => {
  const h = createHarness({
    beforeEach: () => {
      h.actingAsUser()

      const keys = Array.from({ length: localStorage.length }, (_, index) => localStorage.key(index))

      for (const key of keys) {
        if (key?.includes('my-songs-')) {
          localStorage.removeItem(key)
        }
      }
    },
  })

  const renderComponent = () => {
    h.router.$currentRoute.value = { screen: 'MySongs', path: '/my-songs' }

    return h.render(Component, {
      global: {
        stubs: {
          SongList: SongListStub,
        },
      },
    })
  }

  const sortStorageKey = (suffix: 'field' | 'order') => `${userStore.state.current!.id}::my-songs-sort-${suffix}`

  it('shows the summary count in the header', async () => {
    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 51, song_length: 3060 })
    h.mock(mySongsService, 'paginateMySongs').mockResolvedValue(page(h.factory('song').make(50)))

    renderComponent()

    await screen.findByText('51 songs')
    expect(screen.queryByText('50 songs')).toBeNull()
  })

  it('fetches the first page with the saved sort', async () => {
    const paginateMock = h.mock(mySongsService, 'paginateMySongs').mockResolvedValue(page([]))
    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 0, song_length: 0 })

    renderComponent()

    await waitFor(() => expect(paginateMock).toHaveBeenCalledWith({ sort: 'title', order: 'asc', cursor: '' }))
  })

  it('appends the next page instead of replacing the list', async () => {
    const firstPage = h.factory('song').make(3)
    const secondPage = h.factory('song').make(2)

    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 5, song_length: 300 })
    const paginateMock = h
      .mock(mySongsService, 'paginateMySongs')
      .mockResolvedValueOnce(page(firstPage, 'next'))
      .mockResolvedValueOnce(page(secondPage, null))

    renderComponent()

    await waitFor(() => expect(screen.getByTestId('song-list').textContent).toBe('3'))

    await h.user.click(screen.getByTestId('scroll-end'))

    await waitFor(() => expect(paginateMock).toHaveBeenLastCalledWith({ sort: 'title', order: 'asc', cursor: 'next' }))
    await waitFor(() => expect(screen.getByTestId('song-list').textContent).toBe('5'))
  })

  it('uses the persisted sort and saves a new one', async () => {
    localStorage.setItem(sortStorageKey('field'), JSON.stringify('artist_name'))
    localStorage.setItem(sortStorageKey('order'), JSON.stringify('desc'))

    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 3, song_length: 300 })
    const paginateMock = h.mock(mySongsService, 'paginateMySongs').mockResolvedValue(page(h.factory('song').make(3)))

    renderComponent()

    await waitFor(() => expect(paginateMock).toHaveBeenCalledWith({ sort: 'artist_name', order: 'desc', cursor: '' }))

    await h.user.click(await screen.findByTestId('sort-list'))

    await waitFor(() => expect(paginateMock).toHaveBeenCalledTimes(2))
    expect(paginateMock).toHaveBeenLastCalledWith({ sort: 'artist_name', order: 'desc', cursor: '' })
    expect(JSON.parse(localStorage.getItem(sortStorageKey('field'))!)).toBe('artist_name')
    expect(JSON.parse(localStorage.getItem(sortStorageKey('order'))!)).toBe('desc')
  })

  it('restarts from the first page when refreshed', async () => {
    const firstPage = h.factory('song').make(3)
    const secondPage = h.factory('song').make(2)

    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 5, song_length: 300 })
    const paginateMock = h
      .mock(mySongsService, 'paginateMySongs')
      .mockResolvedValueOnce(page(firstPage, 'next'))
      .mockResolvedValueOnce(page(secondPage, null))
      .mockResolvedValue(page(firstPage, 'next'))

    renderComponent()

    await waitFor(() => expect(screen.getByTestId('song-list').textContent).toBe('3'))
    await h.user.click(screen.getByTestId('scroll-end'))
    await waitFor(() => expect(screen.getByTestId('song-list').textContent).toBe('5'))

    await h.user.click(screen.getByRole('button', { name: 'Refresh' }))

    await waitFor(() => expect(paginateMock).toHaveBeenLastCalledWith({ sort: 'title', order: 'asc', cursor: '' }))
    await waitFor(() => expect(screen.getByTestId('song-list').textContent).toBe('3'))
  })

  it('shows an error and retries', async () => {
    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 3, song_length: 300 })
    const paginateMock = h
      .mock(mySongsService, 'paginateMySongs')
      .mockRejectedValueOnce(new Error('boom'))
      .mockResolvedValue(page(h.factory('song').make(3)))

    renderComponent()

    await screen.findByText("We couldn't load your songs.")
    await h.user.click(screen.getByRole('button', { name: 'Try again' }))

    await waitFor(() => expect(paginateMock).toHaveBeenCalledTimes(2))
    await waitFor(() => expect(screen.getByTestId('song-list').textContent).toBe('3'))
    expect(screen.queryByText("We couldn't load your songs.")).toBeNull()
  })

  it('shows the empty state when there are no songs', async () => {
    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 0, song_length: 0 })
    h.mock(mySongsService, 'paginateMySongs').mockResolvedValue(page([]))

    renderComponent()

    await screen.findByText("You haven't uploaded any songs yet.")
    expect(screen.queryByRole('button', { name: 'Play All' })).toBeNull()
    expect(screen.queryByRole('button', { name: 'Shuffle All' })).toBeNull()
    expect(screen.queryByTestId('song-list-controls')).toBeNull()
  })

  it('does not call the API for a guest', async () => {
    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)

    const summaryMock = h.mock(mySongsService, 'getMySongsSummary')
    const paginateMock = h.mock(mySongsService, 'paginateMySongs')

    renderComponent()

    await screen.findByText("You haven't uploaded any songs yet.")
    expect(summaryMock).not.toHaveBeenCalled()
    expect(paginateMock).not.toHaveBeenCalled()
  })

  it('queues all songs in the current order', async () => {
    h.createAudioPlayer()

    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 3, song_length: 300 })
    h.mock(mySongsService, 'paginateMySongs').mockResolvedValue(page(h.factory('song').make(3)))
    const queueMock = h.mock(mySongsService, 'getMySongsQueue').mockResolvedValue(h.factory('song').make(3))
    const playMock = h.mock(playbackService, 'queueAndPlay')

    renderComponent()

    await screen.findByRole('button', { name: 'Shuffle All' })
    await h.user.keyboard('{Alt>}')
    await h.user.click(screen.getByRole('button', { name: 'Play All' }))
    await h.user.keyboard('{/Alt}')

    await waitFor(() => expect(queueMock).toHaveBeenCalledWith({ sort: 'title', order: 'asc', limit: 500 }))
    await waitFor(() => expect(playMock).toHaveBeenCalled())
  })

  it('queues a random selection when shuffling', async () => {
    h.createAudioPlayer()

    h.mock(mySongsService, 'getMySongsSummary').mockResolvedValue({ song_count: 3, song_length: 300 })
    h.mock(mySongsService, 'paginateMySongs').mockResolvedValue(page(h.factory('song').make(3)))
    const queueMock = h.mock(mySongsService, 'getMySongsQueue').mockResolvedValue(h.factory('song').make(3))
    h.mock(playbackService, 'queueAndPlay')
    const fetchInOrderMock = h.mock(queueStore, 'fetchInOrder')
    const fetchRandomMock = h.mock(queueStore, 'fetchRandom')

    renderComponent()

    await h.user.click(await screen.findByRole('button', { name: 'Shuffle All' }))

    await waitFor(() => expect(queueMock).toHaveBeenCalledWith({ order: 'rand', limit: 500 }))
    expect(fetchInOrderMock).not.toHaveBeenCalled()
    expect(fetchRandomMock).not.toHaveBeenCalled()
  })
})
