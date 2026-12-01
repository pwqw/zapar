import { http } from '@/services/http'
import type { Banner, RuntimeBanner } from '@/features/promo-banners/types'

export interface PromoBannerSettingsPayload {
  banners: Banner[]
}

export interface PromoBannerSavePayload {
  banners: Banner[]
  deactivatedIds: string[]
}

export const promoBannerService = {
  getSettings: async () => await http.get<PromoBannerSettingsPayload>('settings/promo-banners'),

  saveSettings: async (banners: Banner[]) =>
    await http.put<PromoBannerSavePayload>('settings/promo-banners', { banners }),

  getPublicBanners: async () => await http.get<{ banners: RuntimeBanner[] }>('banners'),
}
