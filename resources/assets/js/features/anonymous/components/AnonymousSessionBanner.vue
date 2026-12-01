<template>
  <div
    v-if="isAnonymous"
    aria-live="polite"
    class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-k-fg-10 bg-k-fg-5 px-4 py-2 text-sm text-k-fg"
    role="status"
  >
    <p class="min-w-0 flex-1">{{ t('anonymous.banner.message') }}</p>
    <Btn size="small" variant="highlight" @click.prevent="anonymousSessionStore.openAuthScreen()">
      {{ t('anonymous.banner.create_account') }}
    </Btn>
  </div>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'

import Btn from '@/components/ui/form/Btn.vue'

const { t } = useI18n()
const { isAnonymous } = useAnonymousSession()
</script>
