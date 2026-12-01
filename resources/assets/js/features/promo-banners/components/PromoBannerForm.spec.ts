import { fireEvent, screen, waitFor } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import type { Banner } from '@/features/promo-banners/types'

import Component from './PromoBannerForm.vue'

vi.mock('qrcode', () => ({
  default: {
    toDataURL: vi.fn(async () => 'data:image/png;base64,qr'),
  },
}))

const makeBanner = (overrides: Partial<Banner> = {}): Banner => ({
  id: '01HZX',
  placement: 'about_modal',
  title: 'Get the app',
  body: 'Now on the Play Store.',
  link_url: 'https://play.google.com/store/apps/details?id=test',
  link_label: 'Play Store',
  image: null,
  image_url: null,
  qr_mode: 'none',
  qr_image: null,
  qr_image_url: null,
  audience: 'all',
  starts_at: null,
  ends_at: null,
  enabled: false,
  dismissible: true,
  content_version: 'abc',
  ...overrides,
})

const h = createHarness()

const linkInput = () => screen.getByRole('textbox', { name: 'Link' })

const qrModeSelect = () => screen.getByRole('combobox', { name: 'QR code' })

const submit = async () => await h.user.click(screen.getByRole('button', { name: 'Save' }))

describe('promoBannerForm.vue', () => {
  it.each(['javascript:alert(1)', 'data:text/html,<p>x</p>', '//evil.example.com'])(
    'rejects the unsafe link %s with a visible error',
    async link => {
      const { emitted } = h.render(Component, { props: { banner: makeBanner() } })

      await h.type(linkInput(), link)
      await submit()

      await screen.findByText('Use http/https or an internal path.')
      expect(emitted('save')).toBeUndefined()
    },
  )

  it('rejects an end date before the start date', async () => {
    const { emitted } = h.render(Component, { props: { banner: makeBanner() } })

    await fireEvent.update(screen.getByLabelText('From'), '2030-01-02T10:00')
    await fireEvent.update(screen.getByLabelText('Until'), '2020-01-01T10:00')
    await submit()

    await screen.findByText(/cannot be before/)
    expect(emitted('save')).toBeUndefined()
  })

  it('rejects a generated QR code without a link', async () => {
    const { emitted } = h.render(Component, {
      props: { banner: makeBanner({ link_url: null, qr_mode: 'none' }) },
    })

    await fireEvent.update(qrModeSelect(), 'generated')
    await submit()

    await screen.findByText('Generating a QR code requires a link.')
    expect(emitted('save')).toBeUndefined()
  })

  it('emits the banner when the link and the generated QR code are valid', async () => {
    const { emitted } = h.render(Component, {
      props: { banner: makeBanner({ link_url: null, qr_mode: 'none' }) },
    })

    await h.type(linkInput(), 'https://example.com/app')
    await fireEvent.update(qrModeSelect(), 'generated')
    await submit()

    await waitFor(() => expect(emitted('save')).toHaveLength(1))

    const [savedBanner] = emitted('save')[0] as [Banner]

    expect(savedBanner).toMatchObject({
      link_url: 'https://example.com/app',
      qr_mode: 'generated',
    })
  })
})
