import { http } from '@/services/http'

const toQueryString = (params: LegalAcceptanceQuery) => {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      query.set(key, String(value))
    }
  })

  const serialized = query.toString()

  return serialized ? `?${serialized}` : ''
}

export interface ConsentAcceptancePayload {
  terms: boolean
  privacy: boolean
}

export interface ConsentAcceptanceResult {
  pending: false
  accepted_at: string
}

export const consentService = {
  getConfiguration: async () => await http.get<ConsentConfiguration>('consent/config'),

  getStatus: async () => await http.get<ConsentStatus>('consent/status'),

  accept: async (payload: ConsentAcceptancePayload) =>
    await http.post<ConsentAcceptanceResult>('consent/accept', payload),

  getLegalSettings: async () => await http.get<LegalSettingsResponse>('settings/legal'),

  updateLegalSettings: async (settings: LegalSettings) =>
    await http.put<LegalSettingsResponse>('settings/legal', settings),

  getAcceptances: async (query: LegalAcceptanceQuery = {}) =>
    await http.get<LegalAcceptancePage>(`settings/legal/acceptances${toQueryString(query)}`),
}
