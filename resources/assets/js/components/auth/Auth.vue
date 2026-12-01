<template>
  <div class="flex h-dvh w-full overflow-y-auto" data-testid="auth-layout">
    <div
      class="m-auto flex w-full max-w-4xl flex-col items-center gap-6 px-4 py-8 sm:px-6 md:flex-row md:items-center md:justify-center md:gap-12"
    >
      <aside
        v-if="hasSideSlot"
        class="flex w-full flex-col items-center justify-center gap-5 md:w-auto md:max-w-sm md:items-start"
        data-testid="auth-side-slot"
      >
        <HookSlot name="login.side" />
      </aside>

      <div class="flex w-full flex-col items-center gap-5 md:w-auto">
        <img :src="logo" :alt="t('ui.altText.logo')" class="h-20 w-auto max-w-[180px] object-contain sm:h-24" />

        <HookSlot name="login.banner" />

        <TwoFactorChallengeForm
          v-if="twoFactorLoginToken"
          :login-token="twoFactorLoginToken"
          @cancel="twoFactorLoginToken = ''"
          @verified="$emit('loggedIn')"
        />

        <ForgotPasswordForm v-else-if="showingForgotPasswordForm" @cancel="showingForgotPasswordForm = false" />

        <template v-else>
          <CredentialsLoginForm
            @forgot-password="showingForgotPasswordForm = true"
            @logged-in="$emit('loggedIn')"
            @two-factor-required="twoFactorLoginToken = $event"
          >
            <template #methods>
              <LoginMethods @logged-in="$emit('loggedIn')" @two-factor-required="twoFactorLoginToken = $event" />
            </template>
          </CredentialsLoginForm>
          <PasskeyLoginButton @logged-in="$emit('loggedIn')" />
        </template>
      </div>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { authService } from '@/services/authService'
import { useBranding } from '@/composables/useBranding'
import { useHookSlot } from '@/composables/useHookSlot'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { defineAsyncComponent } from '@/utils/helpers'

import HookSlot from '@/components/utils/HookSlot.vue'
import LoginMethods from './LoginMethods.vue'

const CredentialsLoginForm = defineAsyncComponent(() => import('@/components/auth/CredentialsLoginForm.vue'))
const ForgotPasswordForm = defineAsyncComponent(() => import('@/components/auth/ForgotPasswordForm.vue'))
const PasskeyLoginButton = defineAsyncComponent(() => import('@/components/auth/PasskeyLoginButton.vue'))
const TwoFactorChallengeForm = defineAsyncComponent(
  () => import('@/components/auth/two-factor/TwoFactorChallengeForm.vue'),
)

defineEmits<{ (e: 'loggedIn'): void }>()

const { toastWarning } = useMessageToaster()
const { t } = useI18n()
const { logo } = useBranding()

const showingForgotPasswordForm = ref(false)
const twoFactorLoginToken = ref(window.KOEL.two_factor_login_token ?? '')

const sideSlotComponents = useHookSlot('login.side')
const hasSideSlot = computed(() => sideSlotComponents.value.length > 0)

onMounted(() => {
  if (authService.hasAnonymousSessionExpiredNotice()) {
    authService.clearAnonymousSessionExpiredNotice()
    toastWarning(t('anonymous.expired'))
    return
  }

  if (authService.hasRedirect()) {
    toastWarning('Please log in first.')
  }

  if (window.KOEL.sso_redirect) {
    authService.setRedirect(window.KOEL.sso_redirect)
    window.KOEL.sso_redirect = null
  }
})
</script>
