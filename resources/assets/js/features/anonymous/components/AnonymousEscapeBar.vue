<template>
  <div v-if="anonymousSessionStore.state.showAuthScreen" class="text-center">
    <Btn size="small" variant="ghost" @click.prevent="anonymousSessionStore.closeAuthScreen()">
      {{ t('anonymous.login.keep_listening') }}
    </Btn>
  </div>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'

import Btn from '@/components/ui/form/Btn.vue'

const { t } = useI18n()
</script>
