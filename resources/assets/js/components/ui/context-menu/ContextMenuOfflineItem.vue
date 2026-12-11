<template>
  <template v-if="!isAnonymous && swReady && hasOfflineCapablePlayables(playables)">
    <Separator />
    <MenuItem @click="toggleOffline">{{ allCached ? 'Remove Offline Versions' : 'Make Available Offline' }}</MenuItem>
  </template>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { useContextMenu } from '@/composables/useContextMenu'
import { useOfflinePlayback } from '@/composables/useOfflinePlayback'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

const props = defineProps<{
  playables: Playable[]
  collectionName?: string
}>()

const { MenuItem, Separator, trigger } = useContextMenu()
// ToDo: restore the offline item when audio caching returns; hasOfflineCapablePlayables stays false while the SW can't cache audio.
const { swReady, allPlayablesCached, hasOfflineCapablePlayables, togglePlayablesOffline } = useOfflinePlayback()
const { isAnonymous } = useAnonymousSession()

const allCached = computed(() => allPlayablesCached(props.playables))

const toggleOffline = () =>
  trigger(() => togglePlayablesOffline(props.playables, props.collectionName && `"${props.collectionName}"`))
</script>
