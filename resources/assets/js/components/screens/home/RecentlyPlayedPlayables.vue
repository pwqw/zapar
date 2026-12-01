<template>
  <ShelfSection>
    <template #header>{{ t('screens.recentlyPlayed') }}</template>
    <template #actions>
      <ViewAllRecentlyPlayedPlayablesButton v-if="playables.length" />
    </template>
    <PlayableCardGridSkeleton
      v-if="loading"
      class="-mx-6"
      role="status"
      aria-busy="true"
      :aria-label="t('misc.loading')"
    />
    <template v-else>
      <PlayableCardGrid v-if="playables.length" class="-mx-6" :playables />
      <p v-else>{{ t('emptyStates.mostPlayedEmpty') }}</p>
    </template>
  </ShelfSection>
</template>

<script lang="ts" setup>
import { computed, toRefs } from 'vue'
import { useI18n } from 'vue-i18n'
import { recentlyPlayedStore } from '@/stores/recentlyPlayedStore'
import { isSong } from '@/utils/typeGuards'

import ShelfSection from '@/components/ui/ShelfSection.vue'
import ViewAllRecentlyPlayedPlayablesButton from '@/components/screens/home/ViewAllRecentlyPlayedPlayablesButton.vue'
import PlayableCardGrid from '@/components/screens/home/PlayableCardGrid.vue'
import PlayableCardGridSkeleton from '@/components/screens/home/PlayableCardGridSkeleton.vue'

const props = withDefaults(defineProps<{ loading?: boolean }>(), { loading: false })
const { loading } = toRefs(props)

const { t } = useI18n()

const playables = computed(() =>
  recentlyPlayedStore.excerptState.playables.filter(
    playable => !(isSong(playable) && playable.deleted) && playable.play_count > 0,
  ),
)
</script>
