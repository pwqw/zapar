import { beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { playableStore } from '@/stores/playableStore'
import { offlineManifest } from '@/services/offlineManifest'
import { offlineAudioSupported, shouldWarnUponWindowUnload, useOfflinePlayback } from './useOfflinePlayback'

vi.mock('@/services/offlineManifest', () => ({
  offlineManifest: {
    getAll: vi.fn().mockResolvedValue([]),
    get: vi.fn().mockResolvedValue(undefined),
    put: vi.fn().mockResolvedValue(undefined),
    remove: vi.fn().mockResolvedValue(undefined),
    clear: vi.fn().mockResolvedValue(undefined),
  },
}))

const toastPromiseMock = vi.fn()

vi.mock('@/composables/useMessageToaster', () => ({
  useMessageToaster: () => ({
    toastPromise: toastPromiseMock,
  }),
}))

describe('useOfflinePlayback', () => {
  const h = createHarness()

  const messageListeners: Array<(event: MessageEvent) => void> = []
  const postMessageMock = vi.fn()

  // Set up the SW mock once for all tests
  Object.defineProperty(navigator, 'serviceWorker', {
    value: {
      controller: { postMessage: postMessageMock },
      addEventListener: (_event: string, handler: (event: MessageEvent) => void) => {
        messageListeners.push(handler)
      },
    },
    writable: true,
    configurable: true,
  })

  const simulateMessage = (data: Record<string, any>) => {
    messageListeners.forEach(handler => handler(new MessageEvent('message', { data })))
  }

  // Initialize the composable once to set up the listener
  const {
    makeAvailableOffline,
    removeOfflineCache,
    clearAllOfflineCache,
    isCached,
    isCaching,
    getCachingProgress,
    checkCacheStatus,
    cachedSongIds,
    cachedSongCount,
    cachingProgress,
    manifestEntries,
    togglePlayablesOffline,
    hasOfflineCapablePlayables,
  } = useOfflinePlayback()

  beforeEach(() => {
    postMessageMock.mockClear()
    toastPromiseMock.mockClear()
    cachedSongIds.value.clear()
    cachingProgress.value.clear()
    manifestEntries.value = []
    vi.mocked(offlineManifest.put).mockClear()
    vi.mocked(offlineManifest.remove).mockClear()
    vi.mocked(offlineManifest.clear).mockClear()
  })

  it('reports audio caching as unsupported', () => {
    expect(offlineAudioSupported).toBe(false)
  })

  it('resolves false without messaging the SW when making a song available offline', async () => {
    const song = h.factory('song').make()
    h.mock(playableStore, 'resolveSourceUrl').mockResolvedValue('http://localhost/play/abc123?expires=1&signature=s')

    await expect(makeAvailableOffline(song)).resolves.toBe(false)

    expect(postMessageMock).not.toHaveBeenCalled()
    expect(isCaching(song)).toBe(false)
  })

  it('does not start caching progress that would never settle', async () => {
    const song = h.factory('song').make()
    h.mock(playableStore, 'resolveSourceUrl').mockResolvedValue('http://localhost/play/abc123')

    makeAvailableOffline(song)
    await h.tick()

    expect(cachingProgress.value.size).toBe(0)
    expect(shouldWarnUponWindowUnload()).toBe(false)
  })

  it('does not send DELETE_AUDIO_CACHE when removing a cached song', () => {
    const song = h.factory('song').make()
    h.mock(playableStore, 'getUnsignedSourceUrl').mockReturnValue('http://localhost/play/abc123')

    expect(removeOfflineCache(song)).toBe(false)

    expect(postMessageMock).not.toHaveBeenCalled()
  })

  it('tracks caching progress from SW messages', () => {
    const song = h.factory('song').make()

    cachingProgress.value.set(song.id, 0)
    expect(isCaching(song)).toBe(true)

    simulateMessage({
      type: 'CACHE_AUDIO_PROGRESS',
      songId: song.id,
      progress: 0.5,
      received: 500,
      total: 1000,
    })

    expect(cachingProgress.value.get(song.id)).toBe(0.5)
  })

  it('marks song as cached on CACHE_AUDIO_COMPLETE and persists to manifest', () => {
    const song = h.factory('song').make()
    h.mock(playableStore, 'byId').mockReturnValue(song)

    cachingProgress.value.set(song.id, 0.5)

    simulateMessage({
      type: 'CACHE_AUDIO_COMPLETE',
      songId: song.id,
    })

    expect(isCached(song)).toBe(true)
    expect(cachingProgress.value.has(song.id)).toBe(false)
    expect(offlineManifest.put).toHaveBeenCalledWith(
      expect.objectContaining({
        playable: expect.objectContaining({ id: song.id }),
      }),
    )
  })

  it('removes song from cached set and manifest on DELETE_AUDIO_CACHE_COMPLETE', () => {
    const song = h.factory('song').make()

    cachedSongIds.value.add(song.id)
    expect(isCached(song)).toBe(true)

    simulateMessage({
      type: 'DELETE_AUDIO_CACHE_COMPLETE',
      songId: song.id,
    })

    expect(isCached(song)).toBe(false)
    expect(offlineManifest.remove).toHaveBeenCalledWith(song.id)
  })

  it('cleans up progress on CACHE_AUDIO_ERROR', () => {
    const song = h.factory('song').make()

    cachingProgress.value.set(song.id, 0.3)

    simulateMessage({
      type: 'CACHE_AUDIO_ERROR',
      songId: song.id,
      error: 'Network error',
    })

    expect(isCaching(song)).toBe(false)
  })

  it('does not ask the SW for cache status', () => {
    const songs = [h.factory('song').make(), h.factory('song').make()]
    const urls = ['http://localhost/play/a?t=t1', 'http://localhost/play/b?t=t2']
    h.mock(playableStore, 'getUnsignedSourceUrl').mockReturnValueOnce(urls[0]).mockReturnValueOnce(urls[1])

    checkCacheStatus(songs)

    expect(postMessageMock).not.toHaveBeenCalled()
  })

  it('returns caching progress value', () => {
    const song = h.factory('song').make()
    expect(getCachingProgress(song)).toBe(0)

    cachingProgress.value.set(song.id, 0.75)
    expect(getCachingProgress(song)).toBe(0.75)
  })

  it('computes cached song count', () => {
    expect(cachedSongCount.value).toBe(0)
    cachedSongIds.value.add('a')
    cachedSongIds.value.add('b')
    expect(cachedSongCount.value).toBe(2)
  })

  it('clears all offline cache without messaging the SW', async () => {
    const song = h.factory('song').make()
    h.mock(playableStore, 'getUnsignedSourceUrl').mockReturnValue('http://localhost/play/x?t=token')

    cachedSongIds.value.add(song.id)
    manifestEntries.value = [{ playable: song, cachedAt: Date.now(), size: 0 }]

    await clearAllOfflineCache()

    expect(cachedSongIds.value.size).toBe(0)
    expect(manifestEntries.value).toHaveLength(0)
    expect(offlineManifest.clear).toHaveBeenCalled()
    expect(postMessageMock).not.toHaveBeenCalled()
  })

  it('does not open a toast that would wait for the SW when toggling offline versions', async () => {
    const songs = h.factory('song').make(2)
    h.mock(playableStore, 'getUnsignedSourceUrl').mockReturnValue('http://localhost/play/abc123')

    togglePlayablesOffline(songs, 'favorites')
    await h.tick()

    expect(postMessageMock).not.toHaveBeenCalled()
    expect(toastPromiseMock).not.toHaveBeenCalled()
  })

  it('tells whether any playable can be made available offline', () => {
    expect(hasOfflineCapablePlayables(h.factory('episode').make(2))).toBe(false)
    expect(hasOfflineCapablePlayables([h.factory('episode').make(), h.factory('song').make()])).toBe(false)
  })
})
