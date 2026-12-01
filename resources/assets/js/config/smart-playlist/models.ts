import { i18n } from '@/i18n'

const models: SmartPlaylistModel[] = [
  {
    name: 'title',
    type: 'text',
    label: i18n.global.t('ui.table.title'),
  },
  {
    name: 'album.name',
    type: 'text',
    label: i18n.global.t('ui.table.album'),
  },
  {
    name: 'artist.name',
    type: 'text',
    label: i18n.global.t('ui.table.artist'),
  },
  {
    name: 'genre',
    type: 'text',
    label: i18n.global.t('ui.table.genre'),
  },
  {
    name: 'year',
    type: 'number',
    label: i18n.global.t('ui.table.year'),
  },
  {
    name: 'interactions.play_count',
    type: 'number',
    label: i18n.global.t('smartPlaylists.models.playCount'),
  },
  {
    name: 'interactions.last_played_at',
    type: 'date',
    label: i18n.global.t('smartPlaylists.models.lastPlayed'),
  },
  {
    name: 'length',
    type: 'number',
    label: i18n.global.t('smartPlaylists.models.length'),
    unit: 'seconds',
  },
  {
    name: 'created_at',
    type: 'date',
    label: i18n.global.t('ui.table.dateAdded'),
  },
  {
    name: 'updated_at',
    type: 'date',
    label: i18n.global.t('smartPlaylists.models.dateModified'),
  },
]

export default models
