import { describe, expect, it, vi } from 'vite-plus/test'
import type { Banner, RuntimeBanner } from '@/features/promo-banners/types'

vi.mock('@/services/http', () => ({
  http: {
    get: vi.fn(),
    put: vi.fn(),
  },
}))

import { http } from '@/services/http'
import { promoBannerService } from '@/features/promo-banners/services/promoBannerService'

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

const runtimeBanner: RuntimeBanner = {
  id: banner.id,
  placement: banner.placement,
  title: banner.title,
  body: banner.body,
  link_url: banner.link_url,
  link_label: banner.link_label,
  image_url: null,
  qr_mode: banner.qr_mode,
  qr_image_url: null,
  dismissible: banner.dismissible,
  content_version: banner.content_version,
}

describe('promoBannerService', () => {
  it('loads the admin list from the settings endpoint', async () => {
    vi.mocked(http.get).mockResolvedValue({ banners: [banner] })

    await expect(promoBannerService.getSettings()).resolves.toEqual({ banners: [banner] })
    expect(http.get).toHaveBeenCalledWith('settings/promo-banners')
  })

  it('saves the whole list to the settings endpoint', async () => {
    vi.mocked(http.put).mockResolvedValue({ banners: [banner], deactivatedIds: ['01HZY'] })

    await expect(promoBannerService.saveSettings([banner])).resolves.toEqual({
      banners: [banner],
      deactivatedIds: ['01HZY'],
    })
    expect(http.put).toHaveBeenCalledWith('settings/promo-banners', { banners: [banner] })
  })

  it('loads the public banners from the runtime endpoint', async () => {
    vi.mocked(http.get).mockResolvedValue({ banners: [runtimeBanner] })

    await expect(promoBannerService.getPublicBanners()).resolves.toEqual({ banners: [runtimeBanner] })
    expect(http.get).toHaveBeenCalledWith('banners')
  })
})
