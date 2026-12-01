import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'

const mockManageSettings = vi.fn()
const { mockGetBrandingIdentity, mockSaveBrandingIdentity } = vi.hoisted(() => ({
  mockGetBrandingIdentity: vi.fn(),
  mockSaveBrandingIdentity: vi.fn(),
}))

vi.mock('@/composables/usePolicies', () => ({
  usePolicies: () => ({
    currentUserCan: {
      manageSettings: mockManageSettings,
    },
  }),
}))

vi.mock('@/features/branding/services/brandingIdentityService', () => ({
  getBrandingIdentity: mockGetBrandingIdentity,
  saveBrandingIdentity: mockSaveBrandingIdentity,
}))

interface SettingsTabSummary {
  id: string
  label: string
}

describe('branding registration', () => {
  createHarness()

  beforeEach(() => {
    vi.resetModules()
  })

  afterEach(() => {
    vi.resetModules()
    mockManageSettings.mockReset()
  })

  const registeredTabs = async () => {
    const { Filter } = await import('@/config/hooks')
    const { applyFilters } = await import('@/hooks')
    const { register } = await import('./register')

    register()

    return applyFilters<SettingsTabSummary[]>(Filter.SERVER_SETTINGS_TABS, [])
  }

  it('does not add the identity tab without the manage settings permission', async () => {
    mockManageSettings.mockReturnValue(false)

    const tabs = await registeredTabs()

    expect(tabs.find(tab => tab.id === 'identity')).toBeUndefined()
  })

  it('adds the identity tab with the branding label when the user can manage settings', async () => {
    mockManageSettings.mockReturnValue(true)

    const tab = (await registeredTabs()).find(candidate => candidate.id === 'identity')

    expect(tab).toBeDefined()
    expect(tab?.label).toBe('Branding')
  })

  it('registers without requesting the branding identity', async () => {
    mockManageSettings.mockReturnValue(true)

    const tabs = await registeredTabs()

    expect(mockGetBrandingIdentity).not.toHaveBeenCalled()
    expect(tabs.some(tab => tab.id === 'identity')).toBe(true)
  })
})
