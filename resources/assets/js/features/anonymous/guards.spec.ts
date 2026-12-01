import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { routes } from '@/config/routes'
import type { Route } from '@/router'

const settingsGuard = () => (routes.find(route => route.name === 'settings') as Route | undefined)?.meta?.guard

describe('anonymous navigation', () => {
  const h = createHarness()

  it('blocks the settings screen for an anonymous session', () => {
    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)

    expect(settingsGuard()?.()).toBe(false)
  })

  it('allows the settings screen for a real account', () => {
    h.actingAsUser()

    expect(settingsGuard()?.()).toBe(true)
  })
})
