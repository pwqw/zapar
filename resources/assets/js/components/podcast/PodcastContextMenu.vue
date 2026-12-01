<template>
  <ul>
    <MenuItem @click="play">{{ t('menu.podcast.playAll') }}</MenuItem>
    <MenuItem @click="shuffle">{{ t('menu.podcast.shuffleAll') }}</MenuItem>
    <Separator />
    <template v-if="!isOnPodcastScreen">
      <MenuItem @click="viewDetails">{{ t('ui.viewDetails') }}</MenuItem>
      <Separator />
    </template>
    <MenuItem @click="toggleFavorite">
      {{ podcast.favorite ? t('menu.podcast.undoFavorite') : t('menu.podcast.favorite') }}
    </MenuItem>
    <ContextMenuRatingItem :rateable="podcast" />
    <MenuItem @click="visitWebsite">{{ t('menu.podcast.visitWebsite') }}</MenuItem>
    <HookSlot name="resource.context-menu" :context="{ resource: podcast, resourceType: 'podcast' }" />
    <Separator />
    <MenuItem @click="unsubscribe">{{ t('podcasts.unsubscribe') }}</MenuItem>
  </ul>
</template>

<script lang="ts" setup>
import { computed, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { playableStore } from '@/stores/playableStore'
import { useContextMenu } from '@/composables/useContextMenu'
import { useRouter } from '@/composables/useRouter'
import { eventBus } from '@/utils/eventBus'
import { podcastStore } from '@/stores/podcastStore'
import { useDialogBox } from '@/composables/useDialogBox'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { usePlayCollection } from '@/composables/usePlayCollection'

import ContextMenuRatingItem from '@/components/ui/context-menu/ContextMenuRatingItem.vue'
import HookSlot from '@/components/utils/HookSlot.vue'

const props = defineProps<{ podcast: Podcast }>()
const { podcast } = toRefs(props)

const { t } = useI18n()
const { getRouteParam, go, isCurrentScreen, url } = useRouter()
const { MenuItem, Separator, trigger } = useContextMenu()
const { showConfirmDialog } = useDialogBox()
const { toastSuccess } = useMessageToaster()

const isOnPodcastScreen = computed(() => isCurrentScreen('Podcast') && getRouteParam('id') === podcast.value.id)
const viewDetails = () => trigger(() => go(url('podcasts.show', { id: podcast.value.id })))

const { playCollection } = usePlayCollection()

const playEpisodes = (shuffle: boolean) =>
  trigger(() =>
    playCollection(() => playableStore.fetchEpisodesInPodcast(podcast.value), {
      shuffle,
      emptyMessage: t('podcasts.empty'),
    }),
  )

const play = () => playEpisodes(false)
const shuffle = () => playEpisodes(true)

const unsubscribe = () =>
  trigger(async () => {
    if (await showConfirmDialog(t('podcasts.unsubscribeConfirm'))) {
      await podcastStore.unsubscribe(podcast.value)
      toastSuccess(t('podcasts.unsubscribed'))
      eventBus.emit('PODCAST_UNSUBSCRIBED', podcast.value)
    }
  })

const visitWebsite = () => trigger(() => window.open(podcast.value?.link))

const toggleFavorite = () => trigger(() => podcastStore.toggleFavorite(podcast.value))
</script>
