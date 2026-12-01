<template></template>
          </CredentialsLoginForm>
          <PasskeyLoginButton @logged-in="$emit('loggedIn')" />
        </template>
      </div>
    </div>
  </div>
</template>

<script lang="ts" setup> 'vue'
import { useI18n } from 'vue-i18n'
import { authService } from '@/services/authService'
import { useBranding } from '@/composables/useHookSlot'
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

const showingForgotPasswordForm = ref(false)
const twoFactorLoginToken = ref(window.KOEL.two_factor_login_token ?? '')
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
