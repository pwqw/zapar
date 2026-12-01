import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import type { Component } from 'vue'
import type { Route } from '@/router'

const mockManageSettings = vi.fn()

vi.mock('@/composables/usePolicies', () => ({
  usePolicies: () => ({
    currentUserCan: {
      manageSettings: mockManageSettings,
    },
  }),
}))

describe('embedded-pages registration', () => {
  beforeEach(() => vi.resetModules())

  afterEach(() => vi.resetModules())

  const registerModule = async () => {
    const { Filter } = await import('@/config/hooks')
    const { applyFilters } = await import('@/hooks')
    const { register } = await import('@/features/embedded-pages/register')

    register()

    return { Filter, applyFilters }
  }

  const registeredTabIds = async () => {
    const { Filter, applyFilters } = await registerModule()

    return applyFilters<Array<{ id: string }>>(Filter.SERVER_SETTINGS_TABS, []).map(tab => tab.id)
  }

  it('adds the server settings tab when the user can manage settings', async () => {
    mockManageSettings.mockReturnValue(true)

    expect(await registeredTabIds()).toContain('embedded-pages')
  })

  it('does not add the server settings tab when the user cannot manage settings', async () => {
    mockManageSettings.mockReturnValue(false)

    expect(await registeredTabIds()).not.toContain('embedded-pages')
  })

  it('registers the public document route with its own layout', async () => {
    const { Filter, applyFilters } = await registerModule()
    const { routes: builtInRoutes } = await import('@/config/routes')

    const route = applyFilters<Route[]>(Filter.ROUTES, [...builtInRoutes]).find(({ name }) => name === 'document')

    expect(route).toBeDefined()
    expect(route?.path).toBe('/document/:slug')
    expect(route?.screen).toBe('document')
    expect(route?.meta?.public).toBe(true)
    expect(route?.meta?.layout).toBe('embedded-page')
  })

  it('registers the screen and the layout components', async () => {
    const { Filter, applyFilters } = await registerModule()

    const screens = applyFilters<Partial<Record<ScreenName, Component>>>(Filter.SCREENS, {})
    const layouts = applyFilters<Record<string, Component>>(Filter.LAYOUTS, {})

    expect(screens.document).toBeDefined()
    expect(layouts['embedded-page']).toBeDefined()
  })
})
