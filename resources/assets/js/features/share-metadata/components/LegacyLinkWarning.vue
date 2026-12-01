<template>
  <template v-if="isVisible">
    <Separator />
    <MenuItem aria-disabled="true" class="cursor-default opacity-70" :title="$t('shareMetadata.legacy_link_warning')">
      <template #icon>
        <TriangleAlertIcon :size="16" class="inline-block" />
      </template>
      {{ $t('shareMetadata.legacy_link_warning') }}
    </MenuItem>
  </template>
</template>

<script lang="ts" setup>
import { TriangleAlertIcon } from 'lucide-vue-next'
import { computed } from 'vue'
import { Filter } from '@/config/hooks'
import { applyFilters } from '@/hooks'
import { usesCleanUrls } from '@/utils/clientUrl'
import { isEpisode, isSong } from '@/utils/typeGuards'
import { useContextMenu } from '@/composables/useContextMenu'

const props = defineProps<{ playables: Playable[] }>()

const { MenuItem, Separator } = useContextMenu()

const playable = computed(() => props.playables[0])

const canBeShared = computed(() => {
  if (props.playables.length !== 1) {
    return false
  }

  const shareableByDefault = isEpisode(playable.value) || (isSong(playable.value) && playable.value.is_public)

  return applyFilters<boolean>(Filter.PLAYABLE_CAN_BE_SHARED, shareableByDefault, playable.value)
})

const isVisible = computed(() => !usesCleanUrls() && canBeShared.value)
</script>
