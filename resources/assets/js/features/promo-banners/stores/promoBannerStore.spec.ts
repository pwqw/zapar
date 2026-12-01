import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { useLocalStorage } from '@/composables/useLocalStorage'
import { promoBannerService } from '@/features/promo-banners/services/promoBannerService'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'
import type { RuntimeBanner } from '@/features/promo-banners/types'

vi.mock('@/utils/logger', () => ({
  logger: {
    warn: vi.fn(),
    log: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
  },
}))

const makeBanner = (overrides: Partial<RuntimeBanner> = {}): RuntimeBanner => ({
  id: '01HZX',
  placement: 'footer_bar',
  title: 'Now on the Play Store',
  body: 'Get the app.',
  link_url: 'https://play.google.com/store/apps/details?id=test',
  link_label: 'Play Store',
  image_url: null,
  qr_mode: 'none',
  qr_image_url: null,
  dismissible: true,
  content_version: 'v1',
  ...overrides,
})

const h = createHarness({
  beforeEach: () => {
    localStorage.clear()
    promoBannerStore.banners = []
    promoBannerStore.dismissed = {}
  },
})

const stubPublicBanners = (banners: RuntimeBanner[]) =>
  h.mock(promoBannerService, 'getPublicBanners').mockResolvedValue({ banners })

describe('promoBannerStore', () => {
  it('exposes the first banner of each placement', async () => {
    const about = makeBanner({ id: '01ABOUT', placement: 'about_modal' })
    const footer = makeBanner({ id: '01FOOTER' })
    stubPublicBanners([about, footer])

    await promoBannerStore.load()

    expect(promoBannerStore.aboutBanner?.id).toBe('01ABOUT')
    expect(promoBannerStore.footerBanner?.id).toBe('01FOOTER')
  })

  it('keeps a dismissed banner hidden until its content version changes', async () => {
    const banner = makeBanner({ content_version: 'v1' })
    stubPublicBanners([banner])

    await promoBannerStore.load()
    promoBannerStore.dismiss(banner.id)

    expect(promoBannerStore.isDismissed(banner)).toBe(true)
    expect(useLocalStorage().get('dismissed-promo-banners')).toEqual({ [banner.id]: 'v1' })

    promoBannerStore.dismissed = {}
    await promoBannerStore.load()

    expect(promoBannerStore.isDismissed(banner)).toBe(true)

    const updated = makeBanner({ content_version: 'v2' })
    stubPublicBanners([updated])
    await promoBannerStore.load()

    expect(promoBannerStore.isDismissed(updated)).toBe(false)
  })

  it('replaces the banners when refreshed', async () => {
    stubPublicBanners([makeBanner()])

    await promoBannerStore.load()
    expect(promoBannerStore.footerBanner).not.toBeNull()

    stubPublicBanners([])
    await promoBannerStore.refresh()

    expect(promoBannerStore.footerBanner).toBeNull()
  })

  it('keeps the previous banners when the request fails', async () => {
    stubPublicBanners([makeBanner()])
    await promoBannerStore.load()

    h.mock(promoBannerService, 'getPublicBanners').mockRejectedValue(new Error('offline'))

    await expect(promoBannerStore.refresh()).resolves.toBeUndefined()
    expect(promoBannerStore.footerBanner).not.toBeNull()
  })
})
