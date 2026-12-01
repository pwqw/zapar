import { waitFor } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { useLocalStorage } from '@/composables/useLocalStorage'
import { UiRegion, useUiRegions } from '@/composables/useUiRegions'
import { promoBannerService } from '@/features/promo-banners/services/promoBannerService'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'
import type { RuntimeBanner } from '@/features/promo-banners/types'

import Component from './PromoBannerRuntime.vue'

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

const { isClaimed, release } = useUiRegions()

const h = createHarness({
  beforeEach: () => {
    localStorage.clear()
    promoBannerStore.banners = []
    promoBannerStore.dismissed = {}
  },
  afterEach: () => {
    release(UiRegion.FOOTER_BAR)
    promoBannerStore.banners = []
    promoBannerStore.dismissed = {}
  },
})

const stubPublicBanners = (banners: RuntimeBanner[]) =>
  h.mock(promoBannerService, 'getPublicBanners').mockResolvedValue({ banners })

describe('promoBannerRuntime.vue', () => {
  it('does not claim the footer bar without a footer banner', async () => {
    const publicBanners = stubPublicBanners([])

    h.render(Component)

    await waitFor(() => expect(publicBanners).toHaveBeenCalled())
    await h.tick(2)

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(false)
  })

  it('claims the footer bar while a footer banner exists', async () => {
    stubPublicBanners([makeBanner()])

    h.render(Component)

    await waitFor(() => expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(true))
  })

  it('keeps the claim when the visitor dismissed the footer banner', async () => {
    const banner = makeBanner({ content_version: 'v1' })
    useLocalStorage().set('dismissed-promo-banners', { [banner.id]: 'v1' })
    stubPublicBanners([banner])

    h.render(Component)

    await waitFor(() => expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(true))
    expect(promoBannerStore.isDismissed(promoBannerStore.footerBanner!)).toBe(true)
  })

  it('releases the claim on unmount', async () => {
    stubPublicBanners([makeBanner()])

    const { unmount } = h.render(Component)

    await waitFor(() => expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(true))

    unmount()

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(false)
  })

  it('releases the claim when a refresh removes the footer banner', async () => {
    stubPublicBanners([makeBanner()])

    h.render(Component)

    await waitFor(() => expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(true))

    stubPublicBanners([])
    await promoBannerStore.refresh()

    await waitFor(() => expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(false))
  })
})
