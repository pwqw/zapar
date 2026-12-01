<template>
  <ul>
    <MenuItem @click="play">{{ t('playlists.play') }}</MenuItem>
    <MenuItem @click="shuffle">{{ t('playlists.shuffle') }}</MenuItem>
    <MenuItem @click="addToQueue">{{ t('playlists.addToQueue') }}</MenuItem>
    <MenuItem v-if="canShare">
      {{ t('playlists.share') }}
      <template #subMenuItems>
        <MenuItem v-if="allowEmbedding" @click="showEmbedModal">{{ t('playlists.embed') }}</MenuItem>
        <MenuItem v-if="canShowCollaboration" @click="showCollaborationModal">
          {{ t('playlists.collaborate') }}
        </MenuItem>
      </template>
    </MenuItem>
    <HookSlot name="resource.context-menu" :context="{ resource: playlist, resourceType: 'playlist' }" />
    <template v-if="allowDownload && !isAnonymous">
      <Separator />
      <MenuItem @click="download">{{ t('playlists.download') }}</MenuItem>
    </template>
    <ContextMenuOfflineItem :playables="playlistSongs" :collection-name="playlist.name" />
    <template v-if="canMoveOutOfFolder">
      <Separator />
      <MenuItem @click="moveOutOfFolder">{{ t('playlists.moveOutOfFolder') }}</MenuItem>
    </template>
    <template v-if="canEditPlaylist || canDeletePlaylist">
      <Separator />
      <MenuItem v-if="canEditPlaylist" @click="edit">{{ t('playlists.edit') }}</MenuItem>
      <MenuItem v-if="canDeletePlaylist" @click="destroy">{{ t('playlists.delete') }}</MenuItem>
    </template>
  </ul>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref, toRef, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { eventBus } from '@/utils/eventBus'
import { defineAsyncComponent } from '@/utils/helpers'
import { useContextMenu } from '@/composables/useContextMenu'
import { useModal } from '@/composables/useModal'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { usePolicies } from '@/composables/usePolicies'
import { useKoelPlus } from '@/composables/useKoelPlus'
import { queueStore } from '@/stores/queueStore'
import { playableStore } from '@/stores/playableStore'
import { playlistFolderStore } from '@/stores/playlistFolderStore'
import { playlistStore } from '@/stores/playlistStore'
import { useDialogBox } from '@/composables/useDialogBox'
import { commonStore } from '@/stores/commonStore'
import { useDownload } from '@/composables/useDownload'
import { usePlayCollection } from '@/composables/usePlayCollection'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

import ContextMenuOfflineItem from '@/components/ui/context-menu/ContextMenuOfflineItem.vue'
import HookSlot from '@/components/utils/HookSlot.vue'

const props = defineProps<{ playlist: Playlist }>()
const { playlist } = toRefs(props)

const EditPlaylistForm = defineAsyncComponent(() => import('@/components/playlist/EditPlaylistForm.vue'))
const EditSmartPlaylistForm = defineAsyncComponent(
  () => import('@/components/playlist/smart-playlist/EditSmartPlaylistForm.vue'),
)
const PlaylistCollaborationModal = defineAsyncComponent(
  () => import('@/components/playlist/PlaylistCollaborationModal.vue'),
)
const CreateEmbedForm = defineAsyncComponent(() => import('@/components/embed/CreateEmbedForm.vue'))

const { MenuItem, Separator, trigger } = useContextMenu()
const { t } = useI18n()
const { openModal } = useModal()
const { toastWarning, toastSuccess } = useMessageToaster()
const { isPlus } = useKoelPlus()
const { currentUserCan } = usePolicies()
const allowDownload = toRef(commonStore.state, 'allows_download')
const { showConfirmDialog } = useDialogBox()
const { isAnonymous } = useAnonymousSession()

const allowEmbedding = computed(() => commonStore.state.allows_embedding && currentUserCan.createEmbeds())

const canEditPlaylist = computed(() => currentUserCan.editPlaylist(playlist.value))
const canDeletePlaylist = computed(() => currentUserCan.deletePlaylist(playlist.value))
const canMoveOutOfFolder = computed(() => playlist.value.folder_id !== null && canEditPlaylist.value)
const canShowCollaboration = computed(() => isPlus.value && !playlist.value?.is_smart)
const canShare = computed(() => allowEmbedding.value || canShowCollaboration.value)

const edit = () =>
  trigger(() => {
    const p = playlist.value
    p.is_smart
      ? openModal<'EDIT_SMART_PLAYLIST_FORM'>(EditSmartPlaylistForm, { playlist: p })
      : openModal<'EDIT_PLAYLIST_FORM'>(EditPlaylistForm, { playlist: p })
  })

const destroy = () =>
  trigger(async () => {
    if (await showConfirmDialog(t('playlists.deleteConfirm', { name: playlist.value.name }))) {
      await playlistStore.delete(playlist.value)
      toastSuccess(t('playlists.deleted', { name: playlist.value.name }))
      eventBus.emit('PLAYLIST_DELETED', playlist.value)
    }
  })

const { fromPlaylist } = useDownload()
const download = () => trigger(() => fromPlaylist(playlist.value))

const { playCollection } = usePlayCollection()

const playSongs = (shuffle: boolean) =>
  trigger(() =>
    playCollection(() => playableStore.fetchForPlaylist(playlist.value), {
      shuffle,
      emptyMessage: t('playlists.empty'),
    }),
  )

const play = () => playSongs(false)
const shuffle = () => playSongs(true)

const addToQueue = () =>
  trigger(async () => {
    const songs = await playableStore.fetchForPlaylist(playlist.value)

    if (songs.length) {
      queueStore.queueAfterCurrent(songs)
      toastSuccess(t('playlists.addedToQueue'))
    } else {
      toastWarning(t('playlists.empty'))
    }
  })

const moveOutOfFolder = () => trigger(() => playlistFolderStore.movePlaylistToFolder(playlist.value, null))

const showCollaborationModal = () =>
  trigger(() => openModal<'PLAYLIST_COLLABORATION'>(PlaylistCollaborationModal, { playlist: playlist.value }))
const showEmbedModal = () =>
  trigger(() => openModal<'CREATE_EMBED_FORM'>(CreateEmbedForm, { embeddable: playlist.value }))

const playlistSongs = ref<Playable[]>([])

onMounted(async () => {
  playlistSongs.value = await playableStore.fetchForPlaylist(playlist.value)
})
</script>
