import { http } from '@/services/http'

export interface StartAnonymousSessionData {
  terms: boolean
  privacy: boolean
  locale: string
}

export const anonymousService = {
  startListening: async (data: StartAnonymousSessionData) => (await http.post('me/anonymous', data)) as CompositeToken,
}
