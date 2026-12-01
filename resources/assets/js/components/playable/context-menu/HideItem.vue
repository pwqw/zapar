<template>
  <template v-if="isPlus && onlySongs">
    <Separator />
    <MenuItem v-if="allHidden" @click="unhide">{{ t('ui.buttons.unhide') }}</MenuItem>
    <MenuItem v-else @click="hide">{{ t('ui.buttons.hide') }}</MenuItem>
  </template>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { getPlayableCollectionContentType } from '@/utils/typeGuards'
import { playableStore } from '@/stores/playableStore'
import { useContextMenu } from '@/composables/useContextMenu'
import { useKoelPlus } from '@/composables/useKoelPlus'
import { getHttpErrorMessage } from '@/composables/useErrorHandler'
import { useMessageToaster } from '@/composables/useMessageToaster'

const props = defineProps<{ playables: Playable[] }>()

const { MenuItem, Separator, trigger } = useContextMenu()
const { toastPromise } = useMessageToaster()
const { isPlus } = useKoelPlus()
const { t } = useI18n()

const songs = computed(() => props.playables as Song[])
const onlySongs = computed(() => getPlayableCollectionContentType(props.playables) === 'songs')
const allHidden = computed(() => songs.value.every(({ hidden }) => hidden))

const getSongsCount = () => {
  const item = (songs.value.length === 1 ? t('messages.songSingular') : t('messages.songPlural')).toLowerCase()

  return { count: songs.value.length, item }
}

const hide = () =>
  trigger(() =>
    toastPromise(playableStore.hideSongs(songs.value), {
      loading: t('songs.hiding'),
      success: t('songs.hidden', getSongsCount()),
      error: getHttpErrorMessage,
    }),
  )

const unhide = () =>
  trigger(() =>
    toastPromise(playableStore.unhideSongs(songs.value), {
      loading: t('songs.unhiding'),
      success: t('songs.unhidden', getSongsCount()),
      error: getHttpErrorMessage,
    }),
  )
</script>
