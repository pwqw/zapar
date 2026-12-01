import type { Component } from 'vue'
import { defineComponent } from 'vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import factory from '@/__tests__/factory'
import { Filter } from '@/config/hooks'
import { routes as builtInRoutes } from '@/config/routes'
import { applyFilters } from '@/hooks'
import type { Route } from '@/router'
import LegacyLinkWarning from './components/LegacyLinkWarning.vue'
import ShareResourceAction from './components/ShareResourceAction.vue'
import ShareResourceMenuItem from './components/ShareResourceMenuItem.vue'
import { register } from './register'

const section = (id: string) => ({ id, component: defineComponent({ template: '<li />' }) })

describe('share metadata registration', () => {
  register()

  afterEach(() => {
    window.KOEL.clean_urls = false
  })

  it('points an episode at its canonical client URL without clean URLs', () => {
    window.KOEL.clean_urls = false

    const episode = factory('episode').make()

    expect(applyFilters<string>(Filter.SHAREABLE_URL, 'http://test/#/podcasts/1', episode)).toBe(
      `${window.KOEL.base_url}#/episodes/${episode.id}`,
    )
  })

  it('points an episode at its canonical client URL with clean URLs', () => {
    window.KOEL.clean_urls = true

    const episode = factory('episode').make()

    expect(applyFilters<string>(Filter.SHAREABLE_URL, 'http://test/podcasts/1', episode)).toBe(
      `${window.KOEL.base_url}episodes/${episode.id}`,
    )
  })

  it.each([false, true])('keeps the URL received for a song with clean URLs set to %s', cleanUrls => {
    window.KOEL.clean_urls = cleanUrls

    const song = factory('song').make()
    const url = cleanUrls ? `${window.KOEL.base_url}songs/${song.id}` : `${window.KOEL.base_url}#/songs/${song.id}`

    expect(applyFilters<string>(Filter.SHAREABLE_URL, url, song)).toBe(url)
  })

  it('adds the legacy link warning right after the share section', () => {
    const sections = applyFilters<Array<{ id: string; component: unknown }>>(Filter.PLAYABLE_CONTEXT_MENU_SECTIONS, [
      section('playback'),
      section('share'),
      section('manage'),
    ])

    expect(sections.map(candidate => candidate.id)).toEqual([
      'playback',
      'share',
      'share-metadata-legacy-warning',
      'manage',
    ])
    expect(sections[2].component).toBe(LegacyLinkWarning)
  })

  it('registers the public radio station route and screen', () => {
    const route = applyFilters<Route[]>(Filter.ROUTES, [...builtInRoutes]).find(
      candidate => candidate.name === 'radio-stations.show',
    )

    expect(route?.path).toBe('/radio/stations/:id')
    expect(route?.screen).toBe('Radio.Station')
    expect(route?.meta?.public).toBe(true)

    const screens = applyFilters<Partial<Record<ScreenName, Component>>>(Filter.SCREENS, {})
    expect(screens['Radio.Station']).toBeDefined()
  })

  it('registers the share action in both resource slots', () => {
    const menuItems = applyFilters<Component[]>(Filter.SLOT, [], 'resource.context-menu', {})
    const detailActions = applyFilters<Component[]>(Filter.SLOT, [], 'resource.detail.actions', {})

    expect(menuItems).toContain(ShareResourceMenuItem)
    expect(detailActions).toContain(ShareResourceAction)
  })
})
