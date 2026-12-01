<template>
  <ul>
    <MenuItem @click="play">{{ t('menu.artist.playAll') }}</MenuItem>
    <MenuItem @click="shuffle">{{ t('menu.artist.shuffleAll') }}</MenuItem>
    <Separator />
    <template v-if="!isOnArtistScreen">
      <MenuItem @click="viewDetails">{{ t('ui.viewDetails') }}</MenuItem>
      <Separator />
    </template>
    <MenuItem v-if="!isAnonymous" @click="toggleFavorite">
      {{ artist.favorite ? t('menu.artist.undoFavorite') : t('menu.artist.favorite') }}
    </MenuItem>
    <ContextMenuRatingItem v-if="!isAnonymous" :rateable="artist" />
    <MenuItem v-if="allowEdit" @click="requestEditForm">{{ t('menu.playable.edit') }}</MenuItem>
    <template v-if="isStandardArtist && allowDownload && !isAnonymous">
      <Separator />
      <MenuItem @click="download">{{ t('menu.artist.download') }}</MenuItem>
    </template>
    <template v-if="allowEmbedding">
      <Separator />
      <MenuItem @click="showEmbedModal">{{ t('menu.artist.embed') }}</MenuItem>
    </template>
    <HookSlot name="resource.context-menu" :context="{ resource: artist, resourceType: 'artist' }" />
    <ContextMenuMusicBrainzItem entity-type="artist" :mbid="artist.mbid" />
  </ul>
</template>

<script lang="ts" setup>
import { computed, toRef, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { artistStore } from '@/stores/artistStore'
import { commonStore } from '@/stores/commonStore'
import { playableStore } from '@/stores/playableStore'
import { useDownload } from '@/composables/useDownload'
import { defineAsyncComponent } from '@/utils/helpers'
import { useContextMenu } from '@/composables/useContextMenu'
import { useModal } from '@/composables/useModal'
import { useRouter } from '@/composables/useRouter'
import { usePolicies } from '@/composables/usePolicies'
import { usePlayCollection } from '@/composables/usePlayCollection'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

import ContextMenuRatingItem from '@/components/ui/context-menu/ContextMenuRatingItem.vue'
import ContextMenuMusicBrainzItem from '@/components/ui/context-menu/ContextMenuMusicBrainzItem.vue'
import HookSlot from '@/components/utils/HookSlot.vue'

const props = defineProps<{ artist: Artist }>()
const { artist } = toRefs(props)

const EditArtistForm = defineAsyncComponent(() => import('@/components/artist/EditArtistForm.vue'))
const CreateEmbedForm = defineAsyncComponent(() => import('@/components/embed/CreateEmbedForm.vue'))

const { t } = useI18n()
const { getRouteParam, go, isCurrentScreen, url } = useRouter()
const { MenuItem, Separator, trigger } = useContextMenu()
const { openModal } = useModal()
const { currentUserCan } = usePolicies()
const allowDownload = toRef(commonStore.state, 'allows_download')
const { isAnonymous } = useAnonymousSession()

const isOnArtistScreen = computed(() => isCurrentScreen('Artist') && getRouteParam('id') === artist.value.id)
const viewDetails = () => trigger(() => go(url('artists.show', { id: artist.value.id })))

const allowEmbedding = computed(() => commonStore.state.allows_embedding && currentUserCan.createEmbeds())
const allowEdit = computed(() => currentUserCan.editArtist(artist.value))

const isStandardArtist = computed(() => !artistStore.isUnknown(artist.value) && !artistStore.isVarious(artist.value))

const { playCollection } = usePlayCollection()

const playSongs = (shuffle: boolean) =>
  trigger(() =>
    playCollection(() => playableStore.fetchSongsForArtist(artist.value), {
      shuffle,
      emptyMessage: t('artists.empty'),
    }),
  )

const play = () => playSongs(false)
const shuffle = () => playSongs(true)

const { fromArtist } = useDownload()
const download = () => trigger(() => fromArtist(artist.value))
const toggleFavorite = () => trigger(() => artistStore.toggleFavorite(artist.value))
const requestEditForm = () => trigger(() => openModal<'EDIT_ARTIST_FORM'>(EditArtistForm, { artist: artist.value }))
const showEmbedModal = () =>
  trigger(() => openModal<'CREATE_EMBED_FORM'>(CreateEmbedForm, { embeddable: artist.value }))
</script>
