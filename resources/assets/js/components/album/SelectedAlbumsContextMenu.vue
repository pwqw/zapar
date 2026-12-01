<template>
  <ul>
    <MenuItem @click="play">{{ t('albums.playAll') }}</MenuItem>
    <MenuItem @click="shuffle">{{ t('albums.shuffleAll') }}</MenuItem>
    <Separator v-if="!isAnonymous" />
    <MenuItem v-if="allFavorite && !isAnonymous" @click="undoFavorite">{{ t('albums.undoFavorite') }}</MenuItem>
    <MenuItem v-else-if="!isAnonymous" @click="favorite">{{ t('albums.favorite') }}</MenuItem>
    <template v-if="standardAlbums.length && allowDownload && !isAnonymous">
      <Separator />
      <MenuItem @click="download">{{ t('albums.download') }}</MenuItem>
    </template>
    <ContextMenuOfflineItem :playables="albumSongs" />
  </ul>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref, toRef, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { albumStore } from '@/stores/albumStore'
import { commonStore } from '@/stores/commonStore'
import { playableStore } from '@/stores/playableStore'
import { useContextMenu } from '@/composables/useContextMenu'
import { useDownload } from '@/composables/useDownload'
import { usePlayCollection } from '@/composables/usePlayCollection'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

import ContextMenuOfflineItem from '@/components/ui/context-menu/ContextMenuOfflineItem.vue'

const props = defineProps<{ albums: Album[] }>()
const { albums } = toRefs(props)

const { t } = useI18n()
const { MenuItem, Separator, trigger } = useContextMenu()
const { playCollection } = usePlayCollection()
const { fromAlbums } = useDownload()
const allowDownload = toRef(commonStore.state, 'allows_download')
const { isAnonymous } = useAnonymousSession()

const allFavorite = computed(() => albums.value.every(album => album.favorite))
const standardAlbums = computed(() => albums.value.filter(album => !albumStore.isUnknown(album)))

const playSongs = (shuffle: boolean) =>
  trigger(() =>
    playCollection(() => playableStore.fetchSongsForAlbums(albums.value), {
      shuffle,
      emptyMessage: t('albums.emptySelection'),
    }),
  )

const play = () => playSongs(false)
const shuffle = () => playSongs(true)

const favorite = () => trigger(() => albumStore.favorite(albums.value))
const undoFavorite = () => trigger(() => albumStore.undoFavorite(albums.value))
const download = () => trigger(() => fromAlbums(standardAlbums.value))

const albumSongs = ref<Playable[]>([])

onMounted(async () => {
  albumSongs.value = await playableStore.fetchSongsForAlbums(albums.value)
})
</script>
