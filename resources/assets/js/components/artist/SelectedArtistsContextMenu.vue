<template>
  <ul>
    <MenuItem @click="play">{{ t('menu.artist.playAll') }}</MenuItem>
    <MenuItem @click="shuffle">{{ t('menu.artist.shuffleAll') }}</MenuItem>
    <Separator v-if="!isAnonymous" />
    <MenuItem v-if="allFavorite && !isAnonymous" @click="undoFavorite">{{ t('menu.artist.undoFavorite') }}</MenuItem>
    <MenuItem v-else-if="!isAnonymous" @click="favorite">{{ t('menu.artist.favorite') }}</MenuItem>
    <template v-if="standardArtists.length && allowDownload && !isAnonymous">
      <Separator />
      <MenuItem @click="download">{{ t('menu.artist.download') }}</MenuItem>
    </template>
  </ul>
</template>

<script lang="ts" setup>
import { computed, toRef, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { artistStore } from '@/stores/artistStore'
import { commonStore } from '@/stores/commonStore'
import { playableStore } from '@/stores/playableStore'
import { useContextMenu } from '@/composables/useContextMenu'
import { useDownload } from '@/composables/useDownload'
import { usePlayCollection } from '@/composables/usePlayCollection'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

const props = defineProps<{ artists: Artist[] }>()
const { artists } = toRefs(props)

const { t } = useI18n()
const { MenuItem, Separator, trigger } = useContextMenu()
const { playCollection } = usePlayCollection()
const { fromArtists } = useDownload()
const allowDownload = toRef(commonStore.state, 'allows_download')
const { isAnonymous } = useAnonymousSession()

const allFavorite = computed(() => artists.value.every(artist => artist.favorite))
const standardArtists = computed(() => artists.value.filter(artist => artistStore.isStandard(artist)))

const playSongs = (shuffle: boolean) =>
  trigger(() =>
    playCollection(() => playableStore.fetchSongsForArtists(artists.value), {
      shuffle,
      emptyMessage: t('artists.emptySelection'),
    }),
  )

const play = () => playSongs(false)
const shuffle = () => playSongs(true)

const favorite = () => trigger(() => artistStore.favorite(artists.value))
const undoFavorite = () => trigger(() => artistStore.undoFavorite(artists.value))
const download = () => trigger(() => fromArtists(standardArtists.value))
</script>
