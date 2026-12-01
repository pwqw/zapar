import { MessageSquareTextIcon } from 'lucide-vue-next'
import { Filter } from '@/config/hooks'
import { addFilter, addToHookSlot } from '@/hooks'
import { i18n } from '@/i18n'
import { usePolicies } from '@/composables/usePolicies'
import type { SettingsTab } from '@/components/screens/SettingsScreen.vue'

import WelcomeMessage from '@/features/welcome-message/components/WelcomeMessage.vue'
import WelcomeMessageSettingGroup from '@/features/welcome-message/components/WelcomeMessageSettingGroup.vue'

export const register = () => {
  addToHookSlot('login.banner', WelcomeMessage)

  addFilter<SettingsTab[]>(Filter.SERVER_SETTINGS_TABS, tabs => {
    if (!usePolicies().currentUserCan.manageSettings()) {
      return tabs
    }

    return [
      ...tabs,
      {
        id: 'welcome-message',
        label: i18n.global.t('settings.welcomeMessage'),
        icon: MessageSquareTextIcon,
        component: WelcomeMessageSettingGroup,
      },
    ]
  })
}
