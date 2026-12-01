import { EyeOffIcon } from 'lucide-vue-next'
import { Filter } from '@/config/hooks'
import { addFilter } from '@/hooks'
import { i18n } from '@/i18n'
import { usePolicies } from '@/composables/usePolicies'
import type { SettingsTab } from '@/components/screens/SettingsScreen.vue'

import RemovePlusSettingGroup from '@/features/remove-plus/components/RemovePlusSettingGroup.vue'

export const register = () => {
  addFilter<SettingsTab[]>(Filter.SERVER_SETTINGS_TABS, tabs => {
    if (!usePolicies().currentUserCan.manageSettings()) {
      return tabs
    }

    return [
      ...tabs,
      {
        id: 'remove-plus',
        label: i18n.global.t('removePlus.title'),
        icon: EyeOffIcon,
        component: RemovePlusSettingGroup,
      },
    ]
  })
}
