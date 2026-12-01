import type { Component } from 'vue'
import { describe, expect, it } from 'vite-plus/test'
import { faCloudArrowUp } from '@fortawesome/free-solid-svg-icons'
import { applyFilters } from '@/hooks'
import { Filter } from '@/config/hooks'
import type { Route } from '@/router'
import type { LibrarySidebarItem } from '@/components/layout/main-wrapper/sidebar/SidebarYourLibrarySection.vue'
import { createHarness } from '@/__tests__/TestHarness'

import MySongsScreen from './components/MySongsScreen.vue'
import { register } from './register'

const addedRoutes = () => applyFilters<Route[]>(Filter.ROUTES, [])
const addedScreens = () => applyFilters<Partial<Record<ScreenName, Component>>>(Filter.SCREENS, {})
const libraryItems = () => applyFilters<LibrarySidebarItem[]>(Filter.LIBRARY_SIDEBAR_ITEMS, [])

describe('my-songs module registration', () => {
  register()

  const h = createHarness()

  h.beforeEach(() => h.actingAsUser())

  it('registers one route, one screen and one library item', () => {
    expect(addedRoutes()).toHaveLength(1)
    expect(addedScreens()).toEqual({ MySongs: MySongsScreen })
    expect(libraryItems()).toHaveLength(1)
  })

  it('contributes the my songs item to the library sidebar items filter with its route and screen', () => {
    const items = libraryItems()
    const [item] = items

    expect(items).toHaveLength(1)
    expect(item).toEqual({
      labelKey: 'mySongs.title',
      icon: faCloudArrowUp,
      route: 'my-songs',
      screens: ['MySongs'],
    })
    expect(addedScreens().MySongs).toBe(MySongsScreen)
  })

  it('shows the library item to an authenticated user', () => {
    expect(libraryItems()).toHaveLength(1)
  })

  it('hides the library item from an anonymous session', () => {
    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)

    expect(libraryItems()).toHaveLength(0)
  })

  it('routes the my-songs path to the MySongs screen', () => {
    const [route] = addedRoutes()

    expect(route).toMatchObject({ name: 'my-songs', path: '/my-songs', screen: 'MySongs' })
    expect(addedScreens().MySongs).toBe(MySongsScreen)
  })

  it('blocks the route for an anonymous session and allows a real account', () => {
    const [route] = addedRoutes()

    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)
    expect(route.meta?.guard?.()).toBe(false)

    h.actingAsUser()
    expect(route.meta?.guard?.()).toBe(true)
  })

  it('does not duplicate registrations when registered twice', () => {
    register()

    expect(addedRoutes()).toHaveLength(1)
    expect(Object.keys(addedScreens())).toEqual(['MySongs'])
    expect(libraryItems()).toHaveLength(1)
  })
})
