export interface EncyclopediaTrack {
  title: string
  duration: number
}

export interface EncyclopediaEntry {
  text: string
  source_url: string
  source_name: string
  provider: string
  image_url: string | null
  tracks: EncyclopediaTrack[]
  fetched_at: string
}

export interface EncyclopediaPanelPayload {
  own_description: string | null
  eligible: boolean
  provider_configured: boolean
  can_manage: boolean
  entry: EncyclopediaEntry | null
  status: 'ok' | 'no_results'
}

export type EncyclopediaPanelKind = 'artist' | 'album'
