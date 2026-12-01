<template>
  <template v-if="isCurrentScreen('Queue')">
    <Separator />
    <MenuItem @click="removeFromQueue">{{ $t('menu.playable.removeFromQueue') }}</MenuItem>
    <Separator />
  </template>

  <template v-if="isCurrentScreen('Favorites')">
    <Separator />
    <MenuItem @click="removeFromFavorites">{{ $t('menu.playable.removeFromFavorites') }}</MenuItem>
  </template>
</template>

<script lang="ts" setup>
import { toRefs } from 'vue'
import { useContextMenu } from '@/composables/useContextMenu'
import { usePlayableMenuMethods } from '@/composables/usePlayableMenuMethods'
import { useRouter } from '@/composables/useRouter'

const props = defineProps<{ playables: Playable[] }>()
const { playables } = toRefs(props)

const { MenuItem, Separator, closeContextMenu } = useContextMenu()
const { isCurrentScreen } = useRouter()

const { removeFromQueue, removeFromFavorites } = usePlayableMenuMethods(playables, closeContextMenu)
</script>
