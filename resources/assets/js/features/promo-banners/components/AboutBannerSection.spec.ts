import { screen } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'
import type { RuntimeBanner } from '@/features/promo-banners/types'

import Component from './AboutBannerSection.vue'

vi.mock('qrcode', () => ({
  default: {
    toDataURL: vi.fn(async () => 'data:image/png;base64,qr'),
  },
}))

const makeBanner = (overrides: Partial<RuntimeBanner> = {}): RuntimeBanner => ({
  id: '01HZX',
  placement: 'about_modal',
  title: 'Get the app',
  body: 'Now on the Play Store.',
  link_url: 'https://play.google.com/store/apps/details?id=test',
  link_label: 'Play Store',
  image_url: null,
  qr_mode: 'uploaded',
  qr_image_url: 'https://cdn.test/qr.png',
  dismissible: true,
  content_version: 'v1',
  ...overrides,
})

const h = createHarness({
  beforeEach: () => {
    promoBannerStore.banners = []
    promoBannerStore.dismissed = {}
  },
})

describe('aboutBannerSection.vue', () => {
  it('renders nothing without an about banner', () => {
    const { container } = h.render(Component)

    expect(container.firstElementChild).toBeNull()
  })

  it('renders nothing for a footer banner', () => {
    promoBannerStore.banners = [makeBanner({ placement: 'footer_bar' })]

    const { container } = h.render(Component)

    expect(container.firstElementChild).toBeNull()
  })

  it('renders the about banner as a labelled section with the link and qr code', () => {
    promoBannerStore.banners = [makeBanner()]

    const { container } = h.render(Component)

    const section = container.querySelector('section')
    const heading = screen.getByRole('heading', { level: 3, name: 'Get the app' })
    const link = screen.getByRole('link', { name: 'Play Store' })

    expect(section?.getAttribute('aria-labelledby')).toBe(heading.id)
    expect(heading.id).not.toBe('')
    expect(link.getAttribute('href')).toBe('https://play.google.com/store/apps/details?id=test')
    expect(link.getAttribute('rel')).toBe('noopener noreferrer')
    expect(screen.getByRole('img', { name: 'QR code for Get the app' }).getAttribute('src')).toBe(
      'https://cdn.test/qr.png',
    )
  })

  it('falls back to the default link label when the banner has none', () => {
    promoBannerStore.banners = [makeBanner({ link_label: null })]

    h.render(Component)

    screen.getByRole('link', { name: 'Open link' })
  })
})
