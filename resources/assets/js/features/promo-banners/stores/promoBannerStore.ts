import { reactive } from 'vue'
import { useLocalStorage } from '@/composables/useLocalStorage'
import { logger } from '@/utils/logger'
import { promoBannerService } from '@/features/promo-banners/services/promoBannerService'
import type { Placement, RuntimeBanner } from '@/features/promo-banners/types'

const DISMISSED_BANNERS_KEY = 'dismissed-promo-banners'

const bannerForPlacement = (banners: RuntimeBanner[], placement: Placement): RuntimeBanner | null =>
  banners.find(banner => banner.placement === placement) ?? null

export const promoBannerStore = reactive({
  banners: [] as RuntimeBanner[],
  dismissed: {} as Record<string, string>,

  get aboutBanner(): RuntimeBanner | null {
    return bannerForPlacement(promoBannerStore.banners, 'about_modal')
  },

  get footerBanner(): RuntimeBanner | null {
    return bannerForPlacement(promoBannerStore.banners, 'footer_bar')
  },

  isDismissed: (banner: RuntimeBanner): boolean => promoBannerStore.dismissed[banner.id] === banner.content_version,

  dismiss: (id: string): void => {
    const banner = promoBannerStore.banners.find(candidate => candidate.id === id)

    if (!banner) {
      return
    }

    promoBannerStore.dismissed = { ...promoBannerStore.dismissed, [id]: banner.content_version }
    useLocalStorage().set(DISMISSED_BANNERS_KEY, promoBannerStore.dismissed)
  },

  load: async (): Promise<void> => {
    try {
      promoBannerStore.dismissed = useLocalStorage().get<Record<string, string>>(DISMISSED_BANNERS_KEY) ?? {}

      const { banners } = await promoBannerService.getPublicBanners()
      promoBannerStore.banners = banners
    } catch (error: unknown) {
      logger.error(error)
    }
  },

  refresh: async (): Promise<void> => {
    await promoBannerStore.load()
  },
})
