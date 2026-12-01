import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import type { Component } from 'vue'

const mockManageSettings = vi.fn()

vi.mock('@/composables/usePolicies', () => ({
  usePolicies: () => ({
    currentUserCan: {
      manageSettings: mockManageSettings,
    },
  }),
}))

vi.mock('qrcode', () => ({
  default: {
    toDataURL: vi.fn(async () => 'data:image/png;base64,qr'),
  },
}))

describe('promo-banners registration', () => {
  beforeEach(() => vi.resetModules())

  afterEach(() => vi.resetModules())

  const registerModule = async () => {
    const { Filter } = await import('@/config/hooks')
    const { applyFilters } = await import('@/hooks')
    const { default: PromoBannersSettingGroup } =
      await import('@/features/promo-banners/components/PromoBannersSettingGroup.vue')
    const { default: PromoBannerRuntime } = await import('@/features/promo-banners/components/PromoBannerRuntime.vue')
    const { default: AboutBannerSection } = await import('@/features/promo-banners/components/AboutBannerSection.vue')
    const { default: FooterBannerSlot } = await import('@/features/promo-banners/components/FooterBannerSlot.vue')
    const { register } = await import('@/features/promo-banners/register')

    register()

    return {
      PromoBannersSettingGroup,
      PromoBannerRuntime,
      AboutBannerSection,
      FooterBannerSlot,
      tabs: applyFilters<Array<{ id: string; label: string; component: Component }>>(Filter.SERVER_SETTINGS_TABS, []),
      appTopSlot: applyFilters<Component[]>(Filter.SLOT, [], 'app.top'),
      aboutFooterSlot: applyFilters<Component[]>(Filter.SLOT, [], 'about.version.footer'),
      footerBarSlot: applyFilters<Component[]>(Filter.SLOT, [], 'footer.bar'),
    }
  }

  it('adds the promo banners tab when the user can manage settings', async () => {
    mockManageSettings.mockReturnValue(true)

    const { PromoBannersSettingGroup, tabs } = await registerModule()
    const tab = tabs.find(candidate => candidate.id === 'promo-banners')

    expect(tab?.label).toBe('Banners')
    expect(tab?.component).toBe(PromoBannersSettingGroup)
  })

  it('does not add the promo banners tab when the user cannot manage settings', async () => {
    mockManageSettings.mockReturnValue(false)

    const { tabs } = await registerModule()

    expect(tabs.map(tab => tab.id)).not.toContain('promo-banners')
  })

  it('registers the runtime surfaces in their hook slots', async () => {
    mockManageSettings.mockReturnValue(true)

    const { PromoBannerRuntime, AboutBannerSection, FooterBannerSlot, appTopSlot, aboutFooterSlot, footerBarSlot } =
      await registerModule()

    expect(appTopSlot).toContain(PromoBannerRuntime)
    expect(aboutFooterSlot).toContain(AboutBannerSection)
    expect(footerBarSlot).toContain(FooterBannerSlot)
  })
})
