<template>
  <div class="space-y-4">
    <AlertBox>{{ t('auth.twoFactorEnabledNotice') }}</AlertBox>

    <form v-if="action" class="space-y-3" data-testid="two-factor-manage-form" @submit.prevent="handleSubmit">
      <TwoFactorChallengeInput v-model="data.code" @complete="handleSubmit">
        <template #totp-label>
          <p class="text-[.95rem] text-k-fg-70">{{ t('auth.twoFactorEnterCodeTo', { action: actionLabel }) }}</p>
        </template>
        <template #recovery-label>
          <p class="text-[.95rem] text-k-fg-70">{{ t('auth.twoFactorEnterRecoveryTo', { action: actionLabel }) }}</p>
        </template>
      </TwoFactorChallengeInput>

      <div class="flex gap-2">
        <Btn type="submit">{{ t('auth.submit') }}</Btn>
        <Btn type="button" variant="neutral" @click.prevent="cancel">{{ t('dialogs.cancel') }}</Btn>
      </div>
    </form>

    <div v-else class="flex gap-2">
      <Btn type="button" variant="ghost" bordered @click.prevent="action = 'regenerate'">
        {{ t('auth.regenerateRecoveryCodes') }}
      </Btn>
      <Btn type="button" variant="destructive" @click.prevent="action = 'disable'">{{ t('auth.disable') }}</Btn>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { authService } from '@/services/authService'
import { useDialogBox } from '@/composables/useDialogBox'
import { useForm } from '@/composables/useForm'
import { useMessageToaster } from '@/composables/useMessageToaster'

import Btn from '@/components/ui/form/Btn.vue'
import TwoFactorChallengeInput from '@/components/auth/two-factor/TwoFactorChallengeInput.vue'
import AlertBox from '@/components/ui/AlertBox.vue'

type Action = 'regenerate' | 'disable'

const emit = defineEmits<{ (e: 'regenerated', codes: string[]): void; (e: 'disabled'): void }>()

const { t } = useI18n()
const { toastSuccess, toastError } = useMessageToaster()
const { showConfirmDialog } = useDialogBox()

const action = ref<Action | null>(null)

const actionLabel = computed(() => {
  return action.value === 'disable' ? t('auth.disableTwoFactorAction') : t('auth.regenerateRecoveryCodesAction')
})

const cancel = () => {
  action.value = null
  data.code = ''
}

const { data, handleSubmit } = useForm<{ code: string }>({
  initialValues: { code: '' },
  onSubmit: async ({ code }) => {
    if (action.value === 'regenerate') {
      const result = await authService.regenerateRecoveryCodes(code)
      return { kind: 'regenerated' as const, codes: result.recovery_codes }
    }

    if (!(await showConfirmDialog(t('auth.disableTwoFactorConfirm')))) {
      return { kind: 'cancelled' as const }
    }

    await authService.disableTwoFactor(code)
    return { kind: 'disabled' as const }
  },
  onSuccess: result => {
    if (result.kind === 'regenerated') {
      toastSuccess(t('auth.recoveryCodesRegenerated'))
      emit('regenerated', result.codes)
    } else if (result.kind === 'disabled') {
      toastSuccess(t('auth.twoFactorDisabled'))
      emit('disabled')
    }

    cancel()
  },
  onError: () => toastError(t('auth.invalidCode')),
})
</script>
