<template>
  <div class="flex items-center justify-center h-screen flex-col">
    <div v-if="newEmail" class="w-full sm:w-[320px] p-7 sm:bg-k-fg-10 rounded-lg flex flex-col space-y-5">
      <template v-if="changed">
        <p data-testid="changed">{{ t('auth.emailChangedTo', { email: newEmail }) }}</p>
        <Btn class="text-center" href="/" tag="a">{{ t('auth.goToApp', { app: appName }) }}</Btn>
      </template>

      <form v-else class="flex flex-col space-y-5" @submit.prevent="confirm">
        <p>{{ t('auth.confirmEmailChange', { email: newEmail }) }}</p>
        <Btn :disabled="loading" type="submit">{{ t('settings.confirm') }}</Btn>
      </form>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { authService } from '@/services/authService'
import { base64Decode } from '@/utils/crypto'
import { logger } from '@/utils/logger'
import { useBranding } from '@/composables/useBranding'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { useRouter } from '@/composables/useRouter'

import Btn from '@/components/ui/form/Btn.vue'

const { t } = useI18n()
const { getRouteParam } = useRouter()
const { name: appName } = useBranding()
const { handleHttpError } = useErrorHandler('dialog')
const { toastError } = useMessageToaster()

const INVALID_LINK_MESSAGE = t('auth.invalidLink')

const signedPath = ref('')
const newEmail = ref('')
const changed = ref(false)
const loading = ref(false)

try {
  signedPath.value = base64Decode(decodeURIComponent(getRouteParam('payload')!))
  newEmail.value = new URLSearchParams(signedPath.value.split('?')[1]).get('email') ?? ''
} catch (error: unknown) {
  logger.error(error)
}

if (!newEmail.value) {
  toastError(INVALID_LINK_MESSAGE)
}

const confirm = async () => {
  try {
    loading.value = true
    await authService.confirmEmailChange(signedPath.value)
    changed.value = true
  } catch (error: unknown) {
    handleHttpError(error, {
      403: INVALID_LINK_MESSAGE,
      409: t('auth.emailAlreadyUsed'),
    })
  } finally {
    loading.value = false
  }
}
</script>
