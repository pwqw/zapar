import type { Route } from '@/router'
import { cache } from '@/services/cache'
import { i18n } from '@/i18n'
import { userStore } from '@/stores/userStore'
import { canUploadFromThisDevice } from '@/utils/uploadAccess'

const UUID_REGEX = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}'
const ULID_REGEX = '[0-9A-Za-z]{26}'

const canAccessSettings = () => !(userStore.state.current?.is_anonymous ?? false)

export const routes = [
  {
    name: 'home',
    path: '/home',
    screen: 'Home',
    title: i18n.global.t('screens.home.title'),
  },
  {
    name: '404',
    path: '/404',
    screen: '404',
    title: i18n.global.t('screens.notFound.title'),
    meta: {
      public: true,
    },
  },
  {
    name: 'queue',
    path: '/queue',
    screen: 'Queue',
    title: i18n.global.t('screens.currentQueue'),
  },
  {
    name: 'songs.index',
    path: '/songs',
    screen: 'Songs',
    title: i18n.global.t('screens.allSongs'),
  },
  {
    name: 'albums.index',
    path: '/albums',
    screen: 'Albums',
    title: i18n.global.t('screens.albums'),
  },
  {
    name: 'artists.index',
    path: '/artists',
    screen: 'Artists',
    title: i18n.global.t('screens.artists'),
  },
  {
    name: 'favorites',
    path: '/favorites',
    screen: 'Favorites',
    title: i18n.global.t('screens.favorites'),
  },
  {
    name: 'recently-played',
    path: '/recently-played',
    screen: 'RecentlyPlayed',
    title: i18n.global.t('screens.recentlyPlayed'),
  },
  {
    name: 'statistics',
    path: '/statistics',
    screen: 'Statistics',
    title: i18n.global.t('screens.statistics.title'),
  },
  {
    name: 'offline-songs',
    path: '/offline-songs',
    screen: 'OfflineSongs',
    title: i18n.global.t('sidebar.availableOffline'),
  },
  {
    name: 'search',
    path: '/search',
    screen: 'Search.Excerpt',
    title: i18n.global.t('screens.search'),
  },
  {
    name: 'search.playables',
    path: '/search/songs',
    screen: 'Search.Playables',
    title: i18n.global.t('screens.search'),
  },
  {
    name: 'upload',
    path: '/upload',
    screen: 'Upload',
    title: i18n.global.t('screens.upload'),
    meta: {
      guard: canUploadFromThisDevice,
    },
  },
  {
    name: 'settings',
    path: '/settings/:section?',
    screen: 'Settings',
    title: i18n.global.t('screens.settings'),
    meta: {
      guard: canAccessSettings,
    },
  },
  {
    name: 'users.index',
    path: '/users',
    screen: 'Settings',
    meta: {
      redirect: () => 'settings/users',
    },
  },
  {
    name: 'youtube',
    path: '/youtube',
    screen: 'YouTube',
    title: i18n.global.t('screens.youtube'),
  },
  {
    name: 'profile',
    path: '/profile',
    screen: 'Settings',
    meta: {
      redirect: () => 'settings/profile',
    },
  },
  {
    name: 'visualizer',
    path: 'visualizer',
    screen: 'Visualizer',
    title: i18n.global.t('screens.visualizer.title'),
  },
  {
    name: 'albums.show',
    path: '/albums/:id/:tab?',
    screen: 'Album',
    constraints: {
      id: ULID_REGEX,
      tab: '(songs|other-albums|information)',
    },
  },
  {
    name: 'artists.show',
    path: '/artists/:id/:tab?',
    screen: 'Artist',
    constraints: {
      id: ULID_REGEX,
      tab: '(songs|albums|information|events)',
    },
  },
  {
    name: 'playlists.show',
    path: '/playlists/:id',
    screen: 'Playlist',
    constraints: {
      id: UUID_REGEX,
    },
  },
  {
    name: 'playlist.collaborate',
    path: '/playlist/collaborate/:id',
    screen: 'Playlist.Collaborate',
    constraints: {
      id: UUID_REGEX,
    },
  },
  {
    name: 'genres.index',
    path: '/genres',
    screen: 'Genres',
    title: i18n.global.t('screens.genres'),
  },
  {
    name: 'genres.show',
    path: '/genres/:id',
    screen: 'Genre',
  },
  {
    name: 'podcasts.index',
    path: '/podcasts',
    screen: 'Podcasts',
    title: i18n.global.t('screens.podcasts'),
  },
  {
    name: 'podcasts.show',
    path: '/podcasts/:id',
    screen: 'Podcast',
    constraints: {
      id: UUID_REGEX,
    },
  },
  {
    name: 'episodes.show',
    path: '/episodes/:id',
    screen: 'Episode',
  },
  {
    name: 'radio-stations.index',
    path: '/radio/stations',
    screen: 'Radio.Stations',
    title: i18n.global.t('screens.radioStations'),
  },
  {
    name: 'visualizer',
    path: '/visualizer',
    screen: 'Visualizer',
    title: i18n.global.t('screens.visualizer.title'),
  },
  {
    name: 'songs.queue',
    path: '/songs/:id',
    screen: 'Queue',
    title: i18n.global.t('screens.currentQueue'),
    constraints: {
      id: UUID_REGEX,
    },
    meta: {
      redirect: () => 'queue',
      onResolved: params => cache.set('playable-to-queue', params.id),
    },
  },
  {
    name: 'invitation.accept',
    path: '/invitation/accept/:token',
    screen: 'Invitation.Accept',
    meta: {
      layout: 'invitation',
      public: true,
    },
    constraints: {
      token: UUID_REGEX,
    },
  },
  {
    name: 'password.reset',
    path: '/reset-password/:payload',
    screen: 'Password.Reset',
    meta: {
      public: true,
      layout: 'reset-password',
    },
    constraints: {
      payload: '[a-zA-Z0-9\\+/=]+',
    },
  },
  {
    name: 'email-change.confirm',
    path: '/email-change/:payload',
    screen: 'EmailChange.Confirm',
    meta: {
      public: true,
      layout: 'email-change',
    },
    constraints: {
      payload: '[a-zA-Z0-9\\+/=]+',
    },
  },
  {
    name: 'ai',
    path: '/ai',
    screen: 'AI',
    title: i18n.global.t('ai.title'),
  },
  {
    name: 'media-browser',
    path: '/browse/:folder?',
    screen: 'MediaBrowser',
    title: i18n.global.t('sidebar.mediaBrowser'),
    constraints: {
      folder: UUID_REGEX,
    },
  },
  {
    name: 'embed',
    path: '/embed/:id/:options',
    screen: 'Embed',
    meta: {
      public: true,
      layout: 'embed',
    },
    constraints: {
      id: ULID_REGEX,
    },
  },
] as const satisfies Route[]

export type RouteName = (typeof routes)[number]['name'] | keyof RouteNames
