<template>
  <MenuItem v-if="allowEdit" @click="openEditForm">{{ t('menu.playable.edit') }}</MenuItem>
  <MenuItem v-if="downloadable" @click="download">{{ t('menu.playable.download') }}</MenuItem>
  <MenuItem v-if="canToggleOffline" @click="toggleOffline">
    {{ allCached ? t('offline.removeOfflineVersions') : t('offline.makeAvailableOffline') }}
  </MenuItem>

  <template v-if="canBeRemovedFromPlaylist">
    <Separator />
    <MenuItem @click="removePlayablesFromPlaylist">{{ t('menu.playable.removeFromPlaylist') }}</MenuItem>
  </template>

  <template v-if="allowEdit">
    <Separator />
    <MenuItem @click="deleteFromFilesystem">{{ t('menu.playable.deleteFromFilesystem') }}</MenuItem>
  </template>
</template>

<script lang="ts" setup>
import { computed, toRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { defineAsyncComponent } from '@/utils/helpers'
import { eventBus } from '@/utils/eventBus'
import { logger } from '@/utils/logger'
import { getPlayableCollectionContentType } from '@/utils/typeGuards'
import { commonStore } from '@/stores/commonStore'
import { playableStore } from '@/stores/playableStore'
import { playlistStore } from '@/stores/playlistStore'
import { useContextMenu } from '@/composables/useContextMenu'
import { useDialogBox } from '@/composables/useDialogBox'
import { useDownload } from '@/composables/useDownload'
import { getHttpErrorMessage } from '@/composables/useErrorHandler'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { useModal } from '@/composables/useModal'
import { useOfflinePlayback } from '@/composables/useOfflinePlayback'
import { usePlaylistContentManagement } from '@/composables/usePlaylistContentManagement'
import { usePolicies } from '@/composables/usePolicies'
import { useRouter } from '@/composables/useRouter'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

const props = defineProps<{ playables: Playable[] }>()

const EditSongForm = defineAsyncComponent(() => import('@/components/playable/EditSongForm.vue'))

const { MenuItem, Separator, trigger } = useContextMenu()
const { toastPromise } = useMessageToaster()
const { t } = useI18n()
const { showConfirmDialog } = useDialogBox()
const { openModal } = useModal()
const { getRouteParam, isCurrentScreen } = useRouter()
const { currentUserCan } = usePolicies()
const allowDownload = toRef(commonStore.state, 'allows_download')
const { removeFromPlaylist } = usePlaylistContentManagement()
const { fromPlayables } = useDownload()
const { swReady, togglePlayablesOffline, isCached } = useOfflinePlayback()
const { isAnonymous } = useAnonymousSession()

const onlySongs = computed(() => getPlayableCollectionContentType(props.playables) === 'songs')
const allowEdit = computed(() => onlySongs.value && currentUserCan.editSong(props.playables as Song[]))

const downloadable = computed(() => {
  if (isAnonymous.value || !allowDownload.value) {
    return false
  }

  return props.playables.length === 1 || commonStore.state.supports_batch_downloading
})

const canToggleOffline = computed(() => onlySongs.value && swReady.value && !isAnonymous.value)
const allCached = computed(() => props.playables.every(playable => isCached(playable)))

const canBeRemovedFromPlaylist = computed(() => {
  if (!isCurrentScreen('Playlist')) {
    return false
  }

  const playlist = playlistStore.byId(getRouteParam('id')!)

  return playlist && !playlist.is_smart
})

const openEditForm = () =>
  trigger(() => openModal<'EDIT_SONG_FORM'>(EditSongForm, { songs: props.playables as Song[], initialTab: 'details' }))

const download = () => trigger(() => fromPlayables(props.playables))

const toggleOffline = () => trigger(() => togglePlayablesOffline(props.playables))

const removePlayablesFromPlaylist = () =>
  trigger(async () => {
    const playlist = playlistStore.byId(getRouteParam('id'))

    if (!playlist) {
      return
    }

    await removeFromPlaylist(playlist, props.playables)
  })

const deleteFromFilesystem = () =>
  trigger(async () => {
    if (!(await showConfirmDialog(t('menu.playable.deleteFromFilesystemConfirm')))) {
      return
    }

    const deleting = playableStore.deleteSongsFromFilesystem(props.playables as Song[])

    const item = (props.playables.length === 1 ? t('messages.songSingular') : t('messages.songPlural')).toLowerCase()

    toastPromise(deleting, {
      loading: t('songs.deleting'),
      success: t('songs.deletedFromFilesystem', { count: props.playables.length, item }),
      error: getHttpErrorMessage,
    })

    try {
      await deleting
      eventBus.emit('SONGS_DELETED', props.playables as Song[])
    } catch (error: unknown) {
      logger.error(error)
    }
  })
</script>
