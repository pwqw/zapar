<template>
  <section
    :aria-label="t('loginCover.region', { name })"
    class="flex w-full max-w-sm flex-col items-center gap-4 text-center md:w-80 md:items-start md:text-left"
    data-testid="login-cover"
  >
    <div class="space-y-3">
      <p class="text-xs font-semibold uppercase tracking-[0.25em] text-k-fg-70">{{ t('loginCover.eyebrow') }}</p>
      <h1 class="text-3xl font-semibold tracking-tight text-balance text-k-fg sm:text-4xl">{{ name }}</h1>
      <p class="max-w-md text-sm leading-7 text-pretty text-k-fg-70 sm:text-base">{{ description }}</p>
    </div>

    <div class="h-1 w-16 rounded-full bg-k-highlight" aria-hidden="true" />
  </section>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { useBranding } from '@/composables/useBranding'

const { t } = useI18n()
const { name, description } = useBranding()
</script>
