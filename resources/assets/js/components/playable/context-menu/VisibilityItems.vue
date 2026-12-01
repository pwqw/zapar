<template>
  <template v-if="visibilityActions.length">
    <Separator />
    <MenuItem v-for="{ label, handler } in visibilityActions" :key="label" @click="handler">
      {{ label }}
    </MenuItem>
  </template>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { pluralize } from '@/utils/formatters'
import { getPlayableCollectionContentType } from '@/utils/typeGuards'
import { playableStore } from '@/stores/playableStore'
import { useContextMenu } from '@/composables/useContextMenu'
import { getHttpErrorMessage } from '@/composables/useErrorHandler'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { usePolicies } from '@/composables/usePolicies'
import { useI18n } from 'vue-i18n'

const props = defineProps<{ playables: Playable[] }>()

const { MenuItem, Separator, trigger } = useContextMenu()
const { toastPromise } = useMessageToaster()
const { currentUserCan } = usePolicies()
const { t } = useI18n()

const songs = computed(() => props.playables as Song[])
const onlySongs = computed(() => getPlayableCollectionContentType(props.playables) === 'songs')

const makePublic = () =>
  trigger(() =>
    toastPromise(playableStore.publicizeSongs(songs.value), {
      loading: t('menu.playable.unmarkingAsPrivate'),
      success: t('misc.unmarkedAsPrivate', { item: pluralize(songs.value, 'song') }),
      error: getHttpErrorMessage,
    }),
  )

const makePrivate = () =>
  trigger(() =>
    toastPromise(playableStore.privatizeSongs(songs.value), {
      loading: t('menu.playable.markingAsPrivate'),
      success: t('misc.markedAsPrivate', { item: pluralize(songs.value, 'song') }),
      warning: privatizedIds => {
        if (!privatizedIds.length) {
          return t('misc.cannotMarkAsPrivate')
        }

        if (privatizedIds.length < songs.value.length) {
          return t('misc.someCannotMarkAsPrivate')
        }
      },
      error: getHttpErrorMessage,
    }),
  )

const visibilityActions = computed(() => {
  if (!onlySongs.value || !currentUserCan.canPublishSong(songs.value)) {
    return []
  }

  const visibilities = Array.from(new Set(songs.value.map(song => (song.is_public ? 'public' : 'private'))))

  if (visibilities.length === 2) {
    return [
      { label: t('menu.playable.unmarkAsPrivate'), handler: makePublic },
      { label: t('menu.playable.markAsPrivate'), handler: makePrivate },
    ]
  }

  return visibilities[0] === 'public'
    ? [{ label: t('menu.playable.markAsPrivate'), handler: makePrivate }]
    : [{ label: t('menu.playable.unmarkAsPrivate'), handler: makePublic }]
})
</script>
