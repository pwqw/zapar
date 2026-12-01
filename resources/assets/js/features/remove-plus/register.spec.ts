import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'

const mockManageSettings = vi.fn()

vi.mock('@/composables/usePolicies', () => ({
  usePolicies: () => ({
    currentUserCan: {
      manageSettings: mockManageSettings,
    },
  }),
}))

describe('remove-plus server settings tab', () => {
  beforeEach(() => {
    vi.resetModules()
  })

  afterEach(() => {
    vi.resetModules()
  })

  const registeredTabIds = async () => {
    const { Filter } = await import('@/config/hooks')
    const { applyFilters } = await import('@/hooks')
    const { register } = await import('./register')

    register()

    return applyFilters<Array<{ id: string }>>(Filter.SERVER_SETTINGS_TABS, []).map(tab => tab.id)
  }

  it('adds the tab when the user can manage settings', async () => {
    mockManageSettings.mockReturnValue(true)

    expect(await registeredTabIds()).toContain('remove-plus')
  })

  it('does not add the tab when the user cannot manage settings', async () => {
    mockManageSettings.mockReturnValue(false)

    expect(await registeredTabIds()).not.toContain('remove-plus')
  })
})
