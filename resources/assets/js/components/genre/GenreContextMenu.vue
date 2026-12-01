<template>
  <ul>
    <MenuItem @click="play">{{ $t('menu.mediaBrowser.play') }}</MenuItem>
    <MenuItem @click="shuffle">{{ $t('menu.mediaBrowser.shuffle') }}</MenuItem>
    <MenuItem @click="queue">{{ $t('menu.mediaBrowser.addToQueue') }}</MenuItem>
    <HookSlot name="resource.context-menu" :context="{ resource: genre, resourceType: 'genre' }" />
  </ul>
</template>

<script lang="ts" setup>
import { toRefs } from 'vue'
import { useContextMenu } from '@/composables/useContextMenu'
import { playableStore } from '@/stores/playableStore'
import { queueStore } from '@/stores/queueStore'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { usePlayCollection } from '@/composables/usePlayCollection'
import { useI18n } from 'vue-i18n'
import { pluralize } from '@/utils/formatters'

import HookSlot from '@/components/utils/HookSlot.vue'

const props = defineProps<{ genre: Genre }>()
const { genre } = toRefs(props)

const { MenuItem, trigger } = useContextMenu()
const { toastSuccess } = useMessageToaster()
const { t } = useI18n()
const { playCollection } = usePlayCollection()

const playSongs = (random: boolean) =>
  trigger(() =>
    playCollection(() => playableStore.fetchSongsByGenre(genre.value, random), {
      emptyMessage: t('emptyStates.noSongsInGenre'),
    }),
  )

const play = () => playSongs(false)
const shuffle = () => playSongs(true)

const queue = () =>
  trigger(async () => {
    const songs = await playableStore.fetchSongsByGenre(genre.value)
    queueStore.queue(songs)
    toastSuccess(t('misc.addedToQueue', { count: songs.length, item: pluralize(songs, 'song') }))
  })
</script>
