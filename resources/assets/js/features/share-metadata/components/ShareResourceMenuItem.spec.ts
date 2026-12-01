import { screen } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import Component from './ShareResourceMenuItem.vue'

describe('shareResourceMenuItem.vue', () => {
  const h = createHarness()

  afterEach(() => {
    window.KOEL.clean_urls = false
  })

  const renderItem = (resource: { id: string; is_public?: boolean }, resourceType: string) =>
    h.render(Component, { props: { resource, resourceType } })

  it('copies the canonical album link', async () => {
    window.KOEL.clean_urls = true

    const album = h.factory('album').make({ is_shareable: true })
    renderItem(album, 'album')

    await h.user.click(screen.getByText('Copy link'))
    await h.tick()

    expect(navigator.clipboard.writeText).toHaveBeenCalledWith(`http://test/albums/${album.id}`)
  })

  it('disables the action for an album without public songs', () => {
    renderItem(h.factory('album').make({ is_shareable: false }), 'album')

    expect(screen.getByText('Copy link').closest('li')?.getAttribute('aria-disabled')).toBe('true')
  })

  it('disables the action for an artist without public songs', () => {
    renderItem(h.factory('artist').make({ is_shareable: false }), 'artist')

    expect(screen.getByText('Copy link').closest('li')?.getAttribute('aria-disabled')).toBe('true')
  })

  it('copies the canonical radio station link when the station is public', async () => {
    window.KOEL.clean_urls = true

    const station = h.factory('radio-station').make({ is_public: true })
    renderItem(station, 'radio-station')

    await h.user.click(screen.getByText('Copy link'))
    await h.tick()

    expect(navigator.clipboard.writeText).toHaveBeenCalledWith(`http://test/radio/stations/${station.id}`)
  })

  it('disables the action for a private radio station', () => {
    const station = h.factory('radio-station').make({ is_public: false })
    renderItem(station, 'radio-station')

    expect(screen.getByText('Copy link').closest('li')?.getAttribute('aria-disabled')).toBe('true')
    expect(navigator.clipboard.writeText).not.toHaveBeenCalled()
  })

  it('disables the action for a playlist', () => {
    const playlist = h.factory('playlist').make()
    renderItem(playlist, 'playlist')

    expect(screen.getByText('Copy link').closest('li')?.getAttribute('aria-disabled')).toBe('true')
  })

  it('does not render for a genre', () => {
    renderItem(h.factory('genre').make(), 'genre')

    expect(screen.queryByText('Copy link')).toBeNull()
  })
})
