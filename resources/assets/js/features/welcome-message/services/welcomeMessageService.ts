import { http } from '@/services/http'
import type { WelcomeMessagePayload } from '@/features/welcome-message/types'

export const welcomeMessageService = {
  fetch: async () => await http.get<WelcomeMessagePayload>('welcome-message'),

  save: async (payload: WelcomeMessagePayload) => await http.put('settings/welcome-message', payload),
}
