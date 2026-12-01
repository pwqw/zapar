import { PaletteIcon } from 'lucide-vue-next'
import { Filter } from '@/config/hooks'
import { addFilter } from '@/hooks'
import { i18n } from '@/i18n'
import { usePolicies } from '@/composables/usePolicies'
import type { SettingsTab } from '@/components/screens/SettingsScreen.vue'

import BrandingSettingGroup from '@/features/branding/components/BrandingSettingGroup.vue'
import { loadAndApplyBrandingAccent } from '@/features/branding/composables/useBrandingAccent'

export const register = () => {
  addFilter<SettingsTab[]>(Filter.SERVER_SETTINGS_TABS, tabs => {
    if (!usePolicies().currentUserCan.manageSettings()) {
      return tabs
    }

    return [
      ...tabs,
      {
        id: 'identity',
        label: i18n.global.t('branding.title'),
        icon: PaletteIcon,
        component: BrandingSettingGroup,
      },
    ]
  })

  loadAndApplyBrandingAccent()
}
