<template>
  <div class="flex flex-col gap-4 h-full">
    <p class="text-k-fg-70">
      {{ t('preferences.hiddenSongsDescription') }}
      {{ t('preferences.hiddenSongsHint') }}
    </p>

    <PlayableListSkeleton v-if="loading" class="-mx-6" role="status" aria-busy="true" :aria-label="t('ui.loading')" />
    <p v-else-if="!playables.length" class="text-k-fg-50">{{ t('preferences.noHiddenSongs') }}</p>
    <PlayableList v-else ref="playableList" class="flex-1 min-h-0 -mx-6" @press:enter="onPressEnter" />
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { playableStore } from '@/stores/playableStore'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { usePlayableList } from '@/composables/usePlayableList'

import PlayableListSkeleton from '@/components/playable/playable-list/PlayableListSkeleton.vue'

const { t } = useI18n()

const fetchedSongs = ref<Song[]>([])
const loading = ref(true)

const hiddenSongs = computed<Playable[]>(() => fetchedSongs.value.filter(song => song.hidden))

const { PlayableList, playables, playableList, onPressEnter } = usePlayableList(hiddenSongs, {}, { filterable: false })

const { handleHttpError } = useErrorHandler()

onMounted(async () => {
  try {
    fetchedSongs.value = await playableStore.fetchHiddenSongs()
  } catch (error: unknown) {
    handleHttpError(error)
  } finally {
    loading.value = false
  }
})
</script>
