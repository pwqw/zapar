import { screen } from '@testing-library/vue'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { addToHookSlot, type HookHandle, removeFilter } from '@/hooks'
import { commonStore } from '@/stores/commonStore'
import en from '@/locales/en.json'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'
import type { RuntimeBanner } from '@/features/promo-banners/types'

import AboutBannerSection from '@/features/promo-banners/components/AboutBannerSection.vue'
import Component from '@/components/meta/AboutKoelModal.vue'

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

const h = createHarness()

const renderModal = () =>
  h.render(Component, {
    global: {
      stubs: {
        SponsorList: h.stub('sponsor-list'),
      },
    },
  })

describe('aboutKoelModal with the promo banner section', () => {
  let handle: HookHandle | null = null

  beforeEach(() => {
    commonStore.state.current_version = 'v2.3.4'
    commonStore.state.ui = {}
    promoBannerStore.banners = []
    promoBannerStore.dismissed = {}

    handle = addToHookSlot('about.version.footer', AboutBannerSection)
  })

  afterEach(() => {
    promoBannerStore.banners = []
    promoBannerStore.dismissed = {}

    if (handle) {
      removeFilter(handle)
      handle = null
    }
  })

  it('renders the banner as a section between the version and the modal footer', () => {
    promoBannerStore.banners = [makeBanner()]

    const { container } = renderModal()

    const main = container.querySelector<HTMLElement>('main')!
    const versionBlock = container.querySelector<HTMLElement>('.current-version')!
    const bannerSection = screen.getByRole('region', { name: 'Get the app' })
    const footer = container.querySelector<HTMLElement>('footer')!

    expect(main.contains(bannerSection)).toBe(true)
    expect(versionBlock.compareDocumentPosition(bannerSection)).toBe(Node.DOCUMENT_POSITION_FOLLOWING)
    expect(bannerSection.compareDocumentPosition(footer)).toBe(Node.DOCUMENT_POSITION_FOLLOWING)
  })

  it('keeps the modal close control available while the banner is shown', () => {
    promoBannerStore.banners = [makeBanner()]

    const { container } = renderModal()

    const closeButton = screen.getByRole('button', { name: en.ui.buttons.close })
    const style = getComputedStyle(closeButton)

    expect(container.querySelector('footer')!.contains(closeButton)).toBe(true)
    expect(style.display).not.toBe('none')
    expect(style.visibility).not.toBe('hidden')
  })

  it('adds no banner node to the modal without an active banner', () => {
    const { container } = renderModal()

    const main = container.querySelector<HTMLElement>('main')!

    expect(main.querySelector('section')).toBeNull()
    expect(main.querySelector('article')).toBeNull()
  })
})
