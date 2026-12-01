<template>
  <template v-if="allowAnonymous && !anonymousSessionStore.state.showAuthScreen">
    <Btn variant="destructive" class="w-full" data-testid="anonymous-login" @click.prevent="consentOpen = true">
      {{ t('auth.noWantAccount') }}
    </Btn>
    <AnonymousConsentDialog v-model:open="consentOpen" />
  </template>
</template>

<script lang="ts" setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'

import Btn from '@/components/ui/form/Btn.vue'
import AnonymousConsentDialog from '@/features/anonymous/components/AnonymousConsentDialog.vue'

const { t } = useI18n()
const { allowAnonymous } = useAnonymousSession()

const consentOpen = ref(false)
</script>
