<template>
  <section class="flex flex-col gap-2" data-testid="upload-summary">
    <div class="flex items-center justify-end gap-3">
      <p class="text-k-fg-70 tabular-nums">
        {{ t('ui.upload.summary', { uploaded: formatBytes(sentBytes), total: formatBytes(totalBytes) }) }}
        <span v-if="secondsLeft !== null" :data-seconds="Math.round(secondsLeft)" data-testid="time-left">
          {{ t('ui.upload.timeLeft', { time: secondsToHumanReadable(secondsLeft) }) }}
        </span>
      </p>
      <slot />
    </div>
    <progress
      :max="totalBytes || 1"
      :value="sentBytes"
      class="h-1.5 w-full appearance-none overflow-hidden rounded-full bg-k-fg-10 [&::-moz-progress-bar]:bg-k-highlight [&::-webkit-progress-bar]:bg-k-fg-10 [&::-webkit-progress-value]:bg-k-highlight"
      data-testid="upload-progress"
    />
  </section>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { formatBytes, secondsToHumanReadable } from '@/utils/formatters'
import { useUploadProgress } from '@/composables/useUploadProgress'

const { totalBytes, sentBytes, secondsLeft } = useUploadProgress()
const { t } = useI18n()
</script>
