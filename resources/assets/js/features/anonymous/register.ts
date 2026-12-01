import { addToHookSlot } from '@/hooks'
import { registerAnonymousFilters } from '@/features/anonymous/filters'

import AnonymousAuthScreen from '@/features/anonymous/components/AnonymousAuthScreen.vue'
import AnonymousEscapeBar from '@/features/anonymous/components/AnonymousEscapeBar.vue'
import AnonymousLoginButton from '@/features/anonymous/components/AnonymousLoginButton.vue'
import AnonymousSessionBanner from '@/features/anonymous/components/AnonymousSessionBanner.vue'

export const register = () => {
  if (window.KOEL.allow_anonymous) {
    addToHookSlot('login-form.footer', AnonymousLoginButton)
  }

  addToHookSlot('login.banner', AnonymousEscapeBar)
  addToHookSlot('app.top', AnonymousSessionBanner, 20)
  addToHookSlot('app.top', AnonymousAuthScreen, 30)

  registerAnonymousFilters()
}
