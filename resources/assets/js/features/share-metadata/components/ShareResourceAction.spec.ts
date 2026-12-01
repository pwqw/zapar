import { screen } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import Component from './ShareResourceAction.vue'

describe('shareResourceAction.vue', () => {
  const h = createHarness()

  afterEach(() => {
    window.KOEL.clean_urls = false
  })

  it('copies the canonical podcast link', async () => {
    window.KOEL.clean_urls = true

    const podcast = h.factory('podcast').make()
    h.render(Component, { props: { resource: podcast, resourceType: 'podcast' } })

    await h.user.click(screen.getByRole('button', { name: 'Share' }))
    await h.tick()

    expect(navigator.clipboard.writeText).toHaveBeenCalledWith(`http://test/podcasts/${podcast.id}`)
  })

  it('copies the canonical document link', async () => {
    window.KOEL.clean_urls = true

    h.render(Component, { props: { resource: { id: 'listening-guide' }, resourceType: 'document' } })

    await h.user.click(screen.getByRole('button', { name: 'Share' }))
    await h.tick()

    expect(navigator.clipboard.writeText).toHaveBeenCalledWith('http://test/document/listening-guide')
  })

  it('copies the canonical album link when the album has public songs', async () => {
    window.KOEL.clean_urls = true

    const album = h.factory('album').make({ is_shareable: true })
    h.render(Component, { props: { resource: album, resourceType: 'album' } })

    await h.user.click(screen.getByRole('button', { name: 'Share' }))
    await h.tick()

    expect(navigator.clipboard.writeText).toHaveBeenCalledWith(`http://test/albums/${album.id}`)
  })

  it('disables the action for an album without public songs', () => {
    const album = h.factory('album').make({ is_shareable: false })
    h.render(Component, { props: { resource: album, resourceType: 'album' } })

    expect((screen.getByRole('button', { name: 'Share' }) as HTMLButtonElement).disabled).toBe(true)
  })

  it('disables the action for a playlist', () => {
    const playlist = h.factory('playlist').make()
    h.render(Component, { props: { resource: playlist, resourceType: 'playlist' } })

    expect((screen.getByRole('button', { name: 'Share' }) as HTMLButtonElement).disabled).toBe(true)
  })
})
