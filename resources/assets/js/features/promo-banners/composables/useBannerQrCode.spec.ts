import { screen, waitFor } from '@testing-library/vue'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { defineComponent } from 'vue'
import type { PropType } from 'vue'
import QRCode from 'qrcode'
import { createHarness } from '@/__tests__/TestHarness'
import type { Banner } from '@/features/promo-banners/types'

import PromoBannerPreview from '@/features/promo-banners/components/PromoBannerPreview.vue'
import { useBannerQrCode } from './useBannerQrCode'

vi.mock('qrcode', () => ({
  default: {
    toDataURL: vi.fn(),
  },
}))

const link = 'https://play.google.com/store/apps/details?id=test'

const makeBanner = (overrides: Partial<Banner> = {}): Banner => ({
  id: '01HZX',
  placement: 'about_modal',
  title: 'Get the app',
  body: 'Now on the Play Store.',
  link_url: link,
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
  ...overrides,
})

const QrHost = defineComponent({
  props: {
    link: { type: String as PropType<string | null>, default: null },
  },
  setup(props) {
    const { dataUrl, error } = useBannerQrCode(() => props.link)

    return { dataUrl, error }
  },
  template: `
    <img v-if="dataUrl" data-testid="qr-image" :src="dataUrl" />
    <p v-if="error" data-testid="qr-error" />
  `,
})

const h = createHarness()

const stubFetch = () => {
  const fetchMock = vi.fn()
  vi.stubGlobal('fetch', fetchMock)

  return fetchMock
}

describe('useBannerQrCode', () => {
  beforeEach(() => {
    vi.mocked(QRCode.toDataURL).mockReset().mockResolvedValue('data:image/png;base64,qr')
  })

  afterEach(() => vi.unstubAllGlobals())

  it('generates the qr code locally with qrcode and never calls the network', async () => {
    const fetchMock = stubFetch()

    h.render(QrHost, { props: { link } })

    await waitFor(() => expect(screen.getByTestId('qr-image').getAttribute('src')).toBe('data:image/png;base64,qr'))
    expect(QRCode.toDataURL).toHaveBeenCalledWith(link, { margin: 2, width: 256, errorCorrectionLevel: 'M' })
    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('renders the preview surfaces with the local qr code without fetching', async () => {
    const fetchMock = stubFetch()

    h.render(PromoBannerPreview, { props: { banner: makeBanner() } })

    await waitFor(() => expect(screen.getByRole('img').getAttribute('src')).toBe('data:image/png;base64,qr'))
    expect(QRCode.toDataURL).toHaveBeenCalledWith(link, { margin: 2, width: 256, errorCorrectionLevel: 'M' })
    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('clears the qr code when the link is removed', async () => {
    const { rerender } = h.render(QrHost, { props: { link } })

    await waitFor(() => screen.getByTestId('qr-image'))

    await rerender({ link: null })

    await waitFor(() => expect(screen.queryByTestId('qr-image')).toBeNull())
  })

  it('flags an error when qrcode cannot generate the code', async () => {
    vi.mocked(QRCode.toDataURL).mockRejectedValueOnce(new Error('Unable to encode'))

    h.render(QrHost, { props: { link } })

    await waitFor(() => screen.getByTestId('qr-error'))
  })
})
