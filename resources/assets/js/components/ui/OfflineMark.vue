<template>
  <span v-koel-tooltip class="opacity-50!">
    <Icon :icon="faCloudArrowDown" />
    <span class="sr-only">{{ t('ui.tooltips.availableOffline') }}</span>
  </span>
</template>

<script lang="ts" setup>
import { faCloudArrowDown } from '@fortawesome/free-solid-svg-icons'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
</script>
