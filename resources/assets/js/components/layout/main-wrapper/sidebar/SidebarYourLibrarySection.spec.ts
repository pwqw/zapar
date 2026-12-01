import { describe, expect, it } from 'vite-plus/test'
import { faMusic } from '@fortawesome/free-solid-svg-icons'
import { screen } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import { Filter } from '@/config/hooks'
import { addFilter, removeFilter } from '@/hooks'
import type { Route } from '@/router'
import Component, { type LibrarySidebarItem } from './SidebarYourLibrarySection.vue'

describe('sidebarYourLibrarySection.vue', () => {
  const h = createHarness()

  it('shows the built-in items', () => {
    h.actingAsUser().render(Component)
    screen.getByText('All Songs')
    screen.getByText('Albums')
  })

  it('shows the items a module adds through the filter', () => {
    const handle = addFilter<LibrarySidebarItem[]>(Filter.LIBRARY_SIDEBAR_ITEMS, items => [
      ...items,
      { labelKey: 'sidebar.mySongs', icon: faMusic, route: 'home', screens: ['Home'] },
    ])

    h.actingAsUser().render(Component)

    screen.getByText('My Songs')
    screen.getByText('All Songs')

    removeFilter(handle)
  })

  it('adds nothing when no module registers an item', () => {
    h.actingAsUser().render(Component)
    expect(screen.queryByText('My Songs')).toBeNull()
  })

  it('marks the radio item active from its route name even on another screen', () => {
    h.router.activateRoute({
      name: 'radio-stations.index',
      path: '/radio/stations',
      screen: 'Streaming.Index' as ScreenName,
    } as Route)
    h.actingAsUser().render(Component)

    expect(screen.getByRole('link', { name: 'Radio' }).getAttribute('aria-current')).toBe('page')
  })

  it('does not mark unrelated items active for the radio route', () => {
    h.router.activateRoute({
      name: 'radio-stations.index',
      path: '/radio/stations',
      screen: 'Streaming.Index' as ScreenName,
    } as Route)
    h.actingAsUser().render(Component)

    expect(screen.getByRole('link', { name: 'All Songs' }).getAttribute('aria-current')).toBeNull()
  })

  it('does not mark the radio item active on the home screen', () => {
    h.visit('/home')
    h.actingAsUser().render(Component)

    expect(screen.getByRole('link', { name: 'Radio' }).getAttribute('aria-current')).toBeNull()
  })
})
