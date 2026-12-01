import { http } from '@/services/http'
import type { RemovePlusSettings, RemovePlusSettingsPayload } from '@/features/remove-plus/types'

export const removePlusService = {
  fetch: async () => await http.get<RemovePlusSettingsPayload>('settings/remove-plus'),

  save: async (payload: RemovePlusSettings) =>
    await http.put<RemovePlusSettingsPayload>('settings/remove-plus', payload),
}
