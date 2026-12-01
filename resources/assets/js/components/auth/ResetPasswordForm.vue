<template>
  <div class="flex items-center justify-center min-h-screen flex-col gap-5">
    <img :src="logo" :alt="t('ui.altText.logo')" class="h-20 w-auto max-w-[180px] object-contain sm:h-24" />
    <HookSlot name="login.banner" />

    <AuthFormCard v-if="validPayload" @submit="handleSubmit">
      <p class="text-[.95rem] text-k-fg-70 mb-4">{{ t('auth.chooseNewPassword') }}</p>

      <FormRow>
        <PasswordField v-model="data.password" minlength="10" :placeholder="t('auth.newPassword')" required />
        <template #help>{{ t('auth.passwordRequirements') }}</template>
      </FormRow>

      <Btn class="w-full" :disabled="loading" type="submit">{{ t('auth.save') }}</Btn>
    </AuthFormCard>
  </div>
</template>

<script lang="ts" setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { authService } from '@/services/authService'
import { base64Decode } from '@/utils/crypto'
import { logger } from '@/utils/logger'
import { useBranding } from '@/composables/useBranding'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { useRouter } from '@/composables/useRouter'
import { useForm } from '@/composables/useForm'

import PasswordField from '@/components/ui/form/PasswordField.vue'
import Btn from '@/components/ui/form/Btn.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import AuthFormCard from '@/components/auth/AuthFormCard.vue'
import HookSlot from '@/components/utils/HookSlot.vue'

const { t } = useI18n()
const { logo } = useBranding()
const { getRouteParam, go } = useRouter()
const { toastSuccess, toastError } = useMessageToaster()

const email = ref('')
const token = ref('')

const validPayload = computed(() => email.value && token.value)

try {
  ;[email.value, token.value] = base64Decode(decodeURIComponent(getRouteParam('payload')!)).split('|')
} catch (error: unknown) {
  logger.error(error)
  toastError(t('auth.invalidResetLink'))
}

const { data, loading, handleSubmit } = useForm<{ password: string }>({
  initialValues: {
    password: '',
  },
  onSubmit: async ({ password }) => {
    await authService.resetPassword(email.value, password, token.value)
    toastSuccess(t('auth.passwordSet'))
    await authService.login(email.value, password)
  },
  onSuccess: () => setTimeout(() => go('/', true)),
})
</script>
