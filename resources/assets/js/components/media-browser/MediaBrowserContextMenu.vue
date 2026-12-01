<template>
  <ul>
    <MenuItem v-if="isForSingleFolder" @click="openFolder">{{ $t('menu.mediaBrowser.open') }}</MenuItem>
    <MenuItem @click="play">{{ $t('menu.mediaBrowser.play') }}</MenuItem>
    <MenuItem @click="shuffle">{{ $t('menu.mediaBrowser.shuffle') }}</MenuItem>
    <MenuItem @click="queue">{{ $t('menu.mediaBrowser.addToQueue') }}</MenuItem>
  </ul>
</template>

<script lang="ts" setup>
import { computed, onMounted, toRefs } from 'vue'
import { useRouter } from '@/composables/useRouter'
import { useContextMenu } from '@/composables/useContextMenu'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { queueStore } from '@/stores/queueStore'
import { playableStore } from '@/stores/playableStore'
import { pluralize } from '@/utils/formatters'
import { mediaBrowser } from '@/services/mediaBrowser'
import { usePlayCollection } from '@/composables/usePlayCollection'
import { useI18n } from 'vue-i18n'

const props = defineProps<{ items: Array<Folder | Song> }>()
const { items } = toRefs(props)

const { MenuItem, trigger } = useContextMenu()
const { go, url } = useRouter()
const { toastWarning, toastSuccess } = useMessageToaster()
const { t } = useI18n()
const { playCollection } = usePlayCollection()

const isForSingleFolder = computed(() => items.value?.length === 1 && items.value[0].type === 'folders')

let references: MediaReference[]

const openFolder = () => trigger(async () => go(url('media-browser', { folder: (items.value[0] as Folder).id })))

// folder shuffling has already been done server-side, but local songs shuffling is still needed.
const playSongs = (shuffle: boolean) =>
  trigger(() =>
    playCollection(() => playableStore.resolveSongsFromMediaReferences(references, shuffle), {
      shuffle,
      emptyMessage: t('emptyStates.nothingToPlay'),
    }),
  )

const play = () => playSongs(false)
const shuffle = () => playSongs(true)

const queue = () =>
  trigger(async () => {
    const songs = await playableStore.resolveSongsFromMediaReferences(references)

    if (songs.length) {
      queueStore.queue(songs)
      toastSuccess(t('misc.addedToQueue', { count: songs.length, item: pluralize(songs, 'song') }))
    } else {
      toastWarning(t('misc.nothingToQueue'))
    }
  })

onMounted(() => {
  references = mediaBrowser.extractMediaReferences(items.value)
})
</script>
