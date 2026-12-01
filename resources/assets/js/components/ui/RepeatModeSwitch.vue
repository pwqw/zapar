<template>
  <button
    v-koel-tooltip
    :class="{ active: mode !== 'NO_REPEAT' }"
    class="relative text-k-fg-30"
    data-testid="repeat-mode-switch"
    type="button"
    @click.prevent="changeMode"
  >
    <Repeat1 v-if="mode === 'REPEAT_ONE'" :size="16" />
    <Repeat v-else :size="16" />
    <span class="sr-only">{{ t('ui.tooltips.changeRepeatModeCurrent', { mode: readableMode }) }}</span>
  </button>
</template>

<script lang="ts" setup>
import { Repeat, Repeat1 } from 'lucide-vue-next'
import { computed, toRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { preferenceStore } from '@/stores/preferenceStore'
import { playback } from '@/services/playbackManager'

const mode = toRef(preferenceStore.state, 'repeat_mode')
const { t } = useI18n()

const readableMode = computed(() => {
  if (mode.value === 'NO_REPEAT') {
    return t('misc.repeatModes.noRepeat')
  }

  if (mode.value === 'REPEAT_ALL') {
    return t('misc.repeatModes.repeatAll')
  }

  return t('misc.repeatModes.repeatOne')
})

const changeMode = () => playback().rotateRepeatMode()
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';
.active {
  @apply text-k-fg-70;
}

button::after {
  content: '';
  @apply absolute -inset-3;
}
</style>
