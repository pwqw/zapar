<template>
  <div v-if="ssoProviders.length" class="flex w-full flex-col gap-3">
    <div
      v-if="message"
      :class="[
        'flex w-full flex-col items-center gap-1 rounded-sm border px-3 py-2 text-sm text-center',
        isError ? 'border-k-danger text-k-danger' : 'border-k-fg-20 text-k-fg-70',
      ]"
      :role="isError ? 'alert' : 'status'"
    >
      <p>{{ message }}</p>
      <button ref="retryButton" class="underline hover:text-k-fg" type="button" @click.prevent="retry">
        {{ t('auth.tryAgain') }}
      </button>
    </div>

    <div class="flex w-full flex-col gap-3">
      <GoogleLoginButton v-if="ssoProviders.includes('Google')" />
      <OpenIDLoginButton v-if="ssoProviders.includes('OpenID Connect')" @error="onError" @success="onSuccess" />
    </div>
  </div>
</template>

<script lang="ts" setup> 'vue'
import { authService, isTwoFactorChallengeRequired } from '@/services/authService'
import { logger } from '@/utils/logger'
import { navigateTo } from '@/utils/helpers'
import { useI18n } from 'vue-i18n'
import { useMessageToaster } from '@/composables/useMessageToaster'

import GoogleLoginButton from '@/components/auth/sso/GoogleLoginButton.vue'
import OpenIDLoginButton from '@/components/auth/sso/OpenIDLoginButton.vue'

const emit = defineEmits<{
  (e: 'loggedIn'): void
  (e: 'twoFactorRequired', loginToken: string): void
}>()

const { toastError } = useMessageToaster()
const { t } = useI18n()

const ssoProviders = window.KOEL.sso_providers || []

const onError = (error: any) => {
  logger.error('SSO error: ', error)
  toastError(t('auth.loginFailed'))
}

const onSuccess = (loginResponse: LoginResponse) => {
  if (isTwoFactorChallengeRequired(loginResponse)) {
    emit('twoFactorRequired', loginResponse.login_token)
    return
  }

  authService.setTokensUsingCompositeToken(loginResponse)
  authService.maybeRedirect()
  emit('loggedIn')
}</script>
