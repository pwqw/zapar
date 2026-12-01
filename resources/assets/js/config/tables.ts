import { i18n } from '@/i18n'

export interface TableHeaderMenuItem<Column extends string, Field extends string> {
  column: Column
  label: string
  field?: Field
}

export const albumTableColumnConfig = {
  storageKey: 'album-table-columns',
  validColumns: ['name', 'artist', 'time', 'year', 'rating', 'favorite'] as const,
  defaultColumns: ['name', 'artist', 'rating', 'favorite'] as const,
  alwaysVisible: ['name'] as const,
} satisfies {
  storageKey: string
  validColumns: readonly AlbumTableColumnName[]
  defaultColumns: readonly AlbumTableColumnName[]
  alwaysVisible: readonly AlbumTableColumnName[]
}

export const albumTableMenuItems: readonly TableHeaderMenuItem<AlbumTableColumnName, AlbumListSortField>[] = [
  { column: 'name', label: i18n.global.t('ui.table.name'), field: 'name' },
  { column: 'artist', label: i18n.global.t('ui.table.artist'), field: 'artist_name' },
  { column: 'time', label: i18n.global.t('ui.table.time'), field: 'length' },
  { column: 'year', label: i18n.global.t('ui.table.year'), field: 'year' },
  { column: 'rating', label: i18n.global.t('ui.table.rating'), field: 'rating' },
  { column: 'favorite', label: i18n.global.t('ui.table.favorite'), field: 'favorite' },
]

export const artistTableColumnConfig = {
  storageKey: 'artist-table-columns',
  validColumns: ['name', 'rating', 'favorite'] as const,
  defaultColumns: ['name', 'rating', 'favorite'] as const,
  alwaysVisible: ['name'] as const,
} satisfies {
  storageKey: string
  validColumns: readonly ArtistTableColumnName[]
  defaultColumns: readonly ArtistTableColumnName[]
  alwaysVisible: readonly ArtistTableColumnName[]
}

export const artistTableMenuItems: readonly TableHeaderMenuItem<ArtistTableColumnName, ArtistListSortField>[] = [
  { column: 'name', label: i18n.global.t('ui.table.name'), field: 'name' },
  { column: 'rating', label: i18n.global.t('ui.table.rating'), field: 'rating' },
  { column: 'favorite', label: i18n.global.t('ui.table.favorite'), field: 'favorite' },
]

export const radioStationTableColumnConfig = {
  storageKey: 'radio-station-table-columns',
  validColumns: ['name', 'description', 'created_at', 'favorite'] as const,
  defaultColumns: ['name', 'description', 'favorite'] as const,
  alwaysVisible: ['name'] as const,
} satisfies {
  storageKey: string
  validColumns: readonly RadioStationTableColumnName[]
  defaultColumns: readonly RadioStationTableColumnName[]
  alwaysVisible: readonly RadioStationTableColumnName[]
}

export const radioStationTableMenuItems: readonly TableHeaderMenuItem<
  RadioStationTableColumnName,
  RadioStationListSortField
>[] = [
  { column: 'name', label: i18n.global.t('ui.table.name'), field: 'name' },
  { column: 'description', label: i18n.global.t('ui.table.description') },
  { column: 'created_at', label: i18n.global.t('ui.table.dateAdded'), field: 'created_at' },
  { column: 'favorite', label: i18n.global.t('ui.table.favorite'), field: 'favorite' },
]

export const playableListColumnConfig = {
  storageKey: 'playable-list-columns',
  validColumns: [
    'track',
    'genre',
    'year',
    'title',
    'artist',
    'album',
    'duration',
    'play_count',
    'rating',
    'favorite',
    'playlist_collaborator',
    'playlist_added_at',
  ] as const,
  defaultColumns: [
    'track',
    'title',
    'artist',
    'album',
    'duration',
    'favorite',
    'playlist_collaborator',
    'playlist_added_at',
  ] as const,
  alwaysVisible: ['title'] as const,
  responsive: true,
} satisfies {
  storageKey: string
  validColumns: readonly PlayableListColumnName[]
  defaultColumns: readonly PlayableListColumnName[]
  alwaysVisible: readonly PlayableListColumnName[]
  responsive: boolean
}
