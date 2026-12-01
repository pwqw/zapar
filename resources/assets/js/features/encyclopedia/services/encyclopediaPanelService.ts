import { http } from '@/services/http'
import type { EncyclopediaPanelPayload } from '../types'

type EncyclopediaEntity = Artist | Album

const endpointFor = (entity: EncyclopediaEntity) => `encyclopedia/${entity.type}/${entity.id}`

export const encyclopediaPanelService = {
  fetchFor: (entity: EncyclopediaEntity) => http.get<EncyclopediaPanelPayload>(endpointFor(entity)),

  load: (entity: EncyclopediaEntity) => http.post<EncyclopediaPanelPayload>(`${endpointFor(entity)}/load`),

  clear: (entity: EncyclopediaEntity) => http.delete<void>(endpointFor(entity)),
}
