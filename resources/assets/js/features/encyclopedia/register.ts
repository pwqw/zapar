import { Filter, type EncyclopediaInfoPanels } from '@/config/hooks'
import { addFilter } from '@/hooks'

import AlbumEncyclopediaPanel from './components/AlbumEncyclopediaPanel.vue'
import ArtistEncyclopediaPanel from './components/ArtistEncyclopediaPanel.vue'

export const register = (): void => {
  addFilter<EncyclopediaInfoPanels>(Filter.ENCYCLOPEDIA_INFO, panels => ({
    ...panels,
    artist: ArtistEncyclopediaPanel,
    album: AlbumEncyclopediaPanel,
  }))
}
