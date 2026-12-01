import { addToHookSlot } from '@/hooks'

import LoginCover from '@/features/login-cover/components/LoginCover.vue'

export const register = () => {
  addToHookSlot('login.side', LoginCover)
}
