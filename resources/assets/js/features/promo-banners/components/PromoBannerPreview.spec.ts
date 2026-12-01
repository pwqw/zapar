import { screen, waitFor } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { http } from '@/services/http'
import type { Banner } from '@/features/promo-banners/types'

import Component from './PromoBannerPreview.vue'

vi.mock('qrcode', () => ({
  default: {
    toDataURL: vi.fn(async () => 'data:image/png;base64,qr'),
  },
}))

const banner: Banner = {
  id: '01HZX',
  placement: 'about_modal',
  title: 'Get the app',
  body: 'Now on the Play Store.',
  link_url: 'https://play.google.com/store/apps/details?id=test',
  link_label: 'Play Store',
  image: null,
  image_url: null,
  qr_mode: 'generated',
  qr_image: null,
  qr_image_url: null,
  audience: 'all',
  starts_at: null,
  ends_at: null,
  enabled: false,
  dismissible: true,
  content_version: 'abc',
}

const h = createHarness()

describe('promoBannerPreview.vue', () => {
  it('renders the title, the link and the generated QR code without fetching', async () => {
    const requestMock = h.mock(http, 'request')

    h.render(Component, { props: { banner } })

    screen.getByRole('heading', { name: 'Get the app' })
    expect(screen.getAllByRole('link', { name: 'Play Store' })).toHaveLength(2)

    await waitFor(() =>
      expect(screen.getByRole('img', { name: 'QR code for Get the app' })).toHaveProperty(
        'src',
        'data:image/png;base64,qr',
      ),
    )

    expect(requestMock).not.toHaveBeenCalled()
  })
})
