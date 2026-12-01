import { authService } from '@/services/authService'
import { http } from '@/services/http'
import { userStore } from '@/stores/userStore'

export interface InvitationConsentPayload {
  accept_terms: boolean
  accept_privacy: boolean
}

export const invitationService = {
  getUserProspect: async (token: string) => await http.get<User>(`invitations?token=${token}`),

  async accept(token: string, name: string, password: string, consent: InvitationConsentPayload) {
    const compositeToken = await http.post<CompositeToken>('invitations/accept', {
      token,
      name,
      password,
      ...consent,
    })

    authService.setTokensUsingCompositeToken(compositeToken)
  },

  invite: async (emails: string[], role: Role) => {
    const users = await http.post<User[]>('invitations', { emails, role })
    userStore.add(users)
  },

  revoke: async (user: User) => {
    await http.delete(`invitations`, { email: user.email })
    userStore.remove(user)
  },
}
