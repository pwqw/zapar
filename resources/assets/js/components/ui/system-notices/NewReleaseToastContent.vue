<template>
  <span>{{ t('meta.appVersionAvailable', { appName, version }) }}</span>
  <a v-if="releaseUrl" :href="releaseUrl" class="text-k-fg-70 hover:text-k-fg" rel="noopener" target="_blank">
    {{ t('meta.seeWhatsNew') }}
  </a>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'

defineProps<{ appName: string; version: string; releaseUrl?: string }>()

const { t } = useI18n()
</script>
