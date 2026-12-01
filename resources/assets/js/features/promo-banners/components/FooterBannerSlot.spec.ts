import { screen } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { useLocalStorage } from '@/composables/useLocalStorage'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'
import type { RuntimeBanner } from '@/features/promo-banners/types'

import Component from './FooterBannerSlot.vue'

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

describe('footerBannerSlot.vue', () => {
  it('renders nothing without a footer banner', () => {
    const { container } = h.render(Component)

    expect(container.firstElementChild).toBeNull()
  })

  it('renders the footer banner with its link and dismiss control', () => {
    promoBannerStore.banners = [makeBanner()]

    h.render(Component)

    screen.getByRole('region', { name: 'Now on the Play Store' })
    screen.getByRole('link', { name: 'Play Store' })
    screen.getByRole('button', { name: 'Dismiss notice' })
  })

  it('keeps the banner in flow at 375px so the player stays visible', () => {
    promoBannerStore.banners = [makeBanner()]

    const { container } = h.render(Component)

    const region = screen.getByRole('region', { name: 'Now on the Play Store' })
    const rootClasses = region.className.split(/\s+/)

    expect(container.firstElementChild).toBe(region)
    expect(rootClasses).not.toContain('absolute')
    expect(rootClasses).not.toContain('fixed')
    expect(rootClasses).toContain('flex-wrap')
    expect(rootClasses.some(className => className.startsWith('-'))).toBe(false)
    expect(rootClasses.some(className => /^(?:min-|max-)?h-/.test(className))).toBe(false)
  })

  it('hides the bar immediately when dismissed and remembers the content version', async () => {
    const banner = makeBanner()
    promoBannerStore.banners = [banner]

    h.render(Component)

    await h.user.click(screen.getByRole('button', { name: 'Dismiss notice' }))
    await h.tick()

    expect(screen.queryByRole('region', { name: 'Now on the Play Store' })).toBeNull()
    expect(useLocalStorage().get('dismissed-promo-banners')).toEqual({ [banner.id]: banner.content_version })
  })

  it('does not show a banner dismissed at the current content version', () => {
    const banner = makeBanner()
    promoBannerStore.banners = [banner]
    promoBannerStore.dismissed = { [banner.id]: banner.content_version }

    const { container } = h.render(Component)

    expect(container.firstElementChild).toBeNull()
  })

  it('shows the banner again when the content version changed', () => {
    const banner = makeBanner({ content_version: 'v2' })
    promoBannerStore.banners = [banner]
    promoBannerStore.dismissed = { [banner.id]: 'v1' }

    h.render(Component)

    screen.getByRole('region', { name: 'Now on the Play Store' })
  })

  it('does not render a dismiss control when the banner is not dismissible', () => {
    promoBannerStore.banners = [makeBanner({ dismissible: false })]

    h.render(Component)

    expect(screen.queryByRole('button', { name: 'Dismiss notice' })).toBeNull()
  })
})
