<template>
  <ul>
    <MenuItem @click="play">{{ t('albums.playAll') }}</MenuItem>
    <MenuItem @click="shuffle">{{ t('albums.shuffleAll') }}</MenuItem>
    <Separator v-if="!isAnonymous" />
    <MenuItem v-if="!isOnAlbumScreen" @click="viewDetails">{{ t('ui.viewDetails') }}</MenuItem>
    <MenuItem v-if="hasStandardArtist">
      {{ t('menu.playable.goTo') }}
      <template #subMenuItems>
        <MenuItem :title="album.artist_name" @click="viewArtist">
          <template #icon>
            <MicVocalIcon :size="16" class="inline-block" />
          </template>
          {{ album.artist_name }}
        </MenuItem>
      </template>
    </MenuItem>
    <Separator v-if="(!isOnAlbumScreen || hasStandardArtist) && !isAnonymous" />
    <MenuItem v-if="!isAnonymous" @click="toggleFavorite">
      {{ album.favorite ? t('albums.undoFavorite') : t('albums.favorite') }}
    </MenuItem>
    <ContextMenuRatingItem v-if="!isAnonymous" :rateable="album" />
    <template v-if="allowEdit">
      <MenuItem @click="edit">{{ t('menu.playable.edit') }}</MenuItem>
    </template>
    <Separator v-if="!isAnonymous" />
    <template v-if="isStandardAlbum && allowDownload && !isAnonymous">
      <MenuItem @click="download">{{ t('albums.download') }}</MenuItem>
    </template>
    <ContextMenuOfflineItem :playables="albumSongs" :collection-name="album.name" />
    <template v-if="allowEmbedding">
      <Separator />
      <MenuItem @click="showEmbedModal">{{ t('menu.playable.embed') }}</MenuItem>
    </template>
    <HookSlot name="resource.context-menu" :context="{ resource: album, resourceType: 'album' }" />
    <ContextMenuMusicBrainzItem entity-type="release" :mbid="album.mbid" />
  </ul>
</template>

<script lang="ts" setup>
import { MicVocalIcon } from 'lucide-vue-next'
import { computed, onMounted, ref, toRef, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { albumStore } from '@/stores/albumStore'
import { artistStore } from '@/stores/artistStore'
import { commonStore } from '@/stores/commonStore'
import { playableStore } from '@/stores/playableStore'
import { useDownload } from '@/composables/useDownload'
import { defineAsyncComponent } from '@/utils/helpers'
import { useContextMenu } from '@/composables/useContextMenu'
import { useModal } from '@/composables/useModal'
import { usePolicies } from '@/composables/usePolicies'
import { useRouter } from '@/composables/useRouter'
import { usePlayCollection } from '@/composables/usePlayCollection'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

import ContextMenuRatingItem from '@/components/ui/context-menu/ContextMenuRatingItem.vue'
import ContextMenuMusicBrainzItem from '@/components/ui/context-menu/ContextMenuMusicBrainzItem.vue'
import ContextMenuOfflineItem from '@/components/ui/context-menu/ContextMenuOfflineItem.vue'
import HookSlot from '@/components/utils/HookSlot.vue'

const props = defineProps<{ album: Album }>()
const { album } = toRefs(props)

const EditAlbumForm = defineAsyncComponent(() => import('@/components/album/EditAlbumForm.vue'))
const CreateEmbedForm = defineAsyncComponent(() => import('@/components/embed/CreateEmbedForm.vue'))

const { t } = useI18n()
const { getRouteParam, go, isCurrentScreen, url } = useRouter()
const { MenuItem, Separator, trigger } = useContextMenu()
const { openModal } = useModal()
const { currentUserCan } = usePolicies()
const allowDownload = toRef(commonStore.state, 'allows_download')
const { isAnonymous } = useAnonymousSession()

const allowEmbedding = computed(() => commonStore.state.allows_embedding && currentUserCan.createEmbeds())
const allowEdit = computed(() => currentUserCan.editAlbum(album.value))

const isStandardAlbum = computed(() => !albumStore.isUnknown(album.value))
const hasStandardArtist = computed(() => artistStore.isStandard(album.value.artist_name))
const isOnAlbumScreen = computed(() => isCurrentScreen('Album') && getRouteParam('id') === album.value.id)

const viewDetails = () => trigger(() => go(url('albums.show', { id: album.value.id })))
const viewArtist = () => trigger(() => go(url('artists.show', { id: album.value.artist_id })))

const { playCollection } = usePlayCollection()

const playSongs = (shuffle: boolean) =>
  trigger(() =>
    playCollection(() => playableStore.fetchSongsForAlbum(album.value), {
      shuffle,
      emptyMessage: t('albums.empty'),
    }),
  )

const play = () => playSongs(false)
const shuffle = () => playSongs(true)

const edit = () => trigger(() => openModal<'EDIT_ALBUM_FORM'>(EditAlbumForm, { album: album.value }))
const toggleFavorite = () => trigger(() => albumStore.toggleFavorite(album.value))
const { fromAlbum } = useDownload()
const download = () => trigger(() => fromAlbum(album.value))
const showEmbedModal = () => trigger(() => openModal<'CREATE_EMBED_FORM'>(CreateEmbedForm, { embeddable: album.value }))

const albumSongs = ref<Playable[]>([])

onMounted(async () => {
  albumSongs.value = await playableStore.fetchSongsForAlbum(album.value)
})
</script>
