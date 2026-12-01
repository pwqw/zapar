<template>
  <AuthFormCard :failed data-testid="two-factor-challenge-form" @submit="handleSubmit">
    <TwoFactorChallengeInput ref="codeInput" v-model="data.code" @complete="handleSubmit">
      <template #totp-label>
        <p class="text-[.95rem] text-k-fg-70 mb-4">{{ t('auth.enterVerificationCode') }}</p>
      </template>
      <template #recovery-label>
        <p class="text-[.95rem] text-k-fg-70 mb-4">{{ t('auth.enterRecoveryCode') }}</p>
      </template>
    </TwoFactorChallengeInput>

    <Btn class="w-full" data-testid="submit" :disabled="loading" type="submit">{{ t('auth.verify') }}</Btn>

    <Btn
      bordered
      class="w-full !mt-6"
      data-testid="cancel"
      type="button"
      variant="ghost"
      @click.prevent="$emit('cancel')"
    >
      {{ t('auth.backToLogin') }}
    </Btn>
  </AuthFormCard>
</template>

<script lang="ts" setup>
import { onBeforeUnmount, ref, useTemplateRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { authService } from '@/services/authService'
import { logger } from '@/utils/logger'
import { useForm } from '@/composables/useForm'

import Btn from '@/components/ui/form/Btn.vue'
import AuthFormCard from '@/components/auth/AuthFormCard.vue'
import TwoFactorChallengeInput from '@/components/auth/two-factor/TwoFactorChallengeInput.vue'

const props = defineProps<{ loginToken: string }>()
const emit = defineEmits<{ (e: 'verified'): void; (e: 'cancel'): void }>()

const { t } = useI18n()
const failed = ref(false)
const codeInput = useTemplateRef<InstanceType<typeof TwoFactorChallengeInput>>('codeInput')

let errorResetTimer: number | null = null

const clearErrorResetTimer = () => {
  if (errorResetTimer !== null) {
    window.clearTimeout(errorResetTimer)
    errorResetTimer = null
  }
}

const { data, loading, handleSubmit } = useForm<{ code: string }>({
  initialValues: { code: '' },
  toast: {
    loading: t('auth.verifying'),
  },
  onSubmit: async ({ code }) => await authService.submitTwoFactorChallenge(props.loginToken, code),
  onSuccess: () => {
    failed.value = false
    emit('verified')
  },
  onError: (error: unknown) => {
    failed.value = true
    logger.error(error)
    codeInput.value?.reset()
    clearErrorResetTimer()
    errorResetTimer = window.setTimeout(() => {
      failed.value = false
      errorResetTimer = null
    }, 2000)
  },
})

onBeforeUnmount(clearErrorResetTimer)
</script>
