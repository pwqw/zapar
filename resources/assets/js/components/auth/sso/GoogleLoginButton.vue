<template>
  <Btn
    variant="highlight"
    class="inline-flex w-full items-center justify-center gap-2"
    :disabled="connecting"
    :aria-busy="connecting ? 'true' : undefined"
    data-testid="google-login"
    @click.prevent="loginWithGoogle"
  >
    <img :src="googleLogo" alt="" aria-hidden="true" class="h-5 w-5" />
    <span aria-live="polite">{{ connecting ? t('auth.connectingWithGoogle') : t('auth.loginWithGoogle') }}</span>
    <svg
      v-if="connecting"
      aria-hidden="true"
      class="h-4 w-4 animate-spin motion-reduce:animate-none"
      fill="none"
      viewBox="0 0 24 24"
    >
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
      <path class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" fill="currentColor" />
    </svg>
  </Btn>
</template>

<script lang="ts" setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import googleLogo from '@/../img/logos/google.svg'
import { navigateTo } from '@/utils/helpers'

import Btn from '@/components/ui/form/Btn.vue'

const { t } = useI18n()
const connecting = ref(false)

const loginWithGoogle = () => {
  if (connecting.value) {
    return
  }

  connecting.value = true

  const destination = `${window.location.pathname}${window.location.search}${window.location.hash}`
  navigateTo(`/auth/google/redirect?redirect_uri=${encodeURIComponent(destination)}`)
}
</script>
