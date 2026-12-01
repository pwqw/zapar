import { MegaphoneIcon } from 'lucide-vue-next'
import { Filter } from '@/config/hooks'
import { addFilter, addToHookSlot } from '@/hooks'
import { i18n } from '@/i18n'
import { usePolicies } from '@/composables/usePolicies'
import type { SettingsTab } from '@/components/screens/SettingsScreen.vue'

import AboutBannerSection from '@/features/promo-banners/components/AboutBannerSection.vue'
import FooterBannerSlot from '@/features/promo-banners/components/FooterBannerSlot.vue'
import PromoBannerRuntime from '@/features/promo-banners/components/PromoBannerRuntime.vue'
import PromoBannersSettingGroup from '@/features/promo-banners/components/PromoBannersSettingGroup.vue'

export const register = () => {
  addFilter<SettingsTab[]>(Filter.SERVER_SETTINGS_TABS, tabs => {
    if (!usePolicies().currentUserCan.manageSettings()) {
      return tabs
    }

    return [
      ...tabs,
      {
        id: 'promo-banners',
        label: i18n.global.t('promoBanners.tab'),
        icon: MegaphoneIcon,
        component: PromoBannersSettingGroup,
      },
    ]
  })

  addToHookSlot('app.top', PromoBannerRuntime, 50)
  addToHookSlot('about.version.footer', AboutBannerSection)
  addToHookSlot('footer.bar', FooterBannerSlot)
}
