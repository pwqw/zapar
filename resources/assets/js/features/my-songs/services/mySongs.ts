import { http } from '@/services/http'
import { flattenParams } from '@/utils/helpers'

export type MySongsSummary = { song_count: number; song_length: number }

export type MySongsPageParams = {
  sort: MaybeArray<PlayableListSortField>
  order: SortOrder
  cursor: string | null
}

export type MySongsQueueOrder = SortOrder | 'rand'

export type MySongsQueueParams = {
  sort?: MaybeArray<PlayableListSortField>
  order: MySongsQueueOrder
  limit?: number
}

export const mySongsService = {
  paginateMySongs(params: MySongsPageParams) {
    const query = new URLSearchParams(flattenParams({ sort: params.sort, order: params.order }))
    query.set('cursor', params.cursor ?? '')

    return http.get<CursorPaginatorResource<Song>>(`my-songs?${query}`)
  },

  getMySongsSummary() {
    return http.get<MySongsSummary>('my-songs/summary')
  },

  getMySongsQueue(params: MySongsQueueParams) {
    return http.get<Song[]>(`my-songs/queue?${new URLSearchParams(flattenParams(params))}`)
  },
}
