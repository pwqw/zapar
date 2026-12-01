<template>
  <SettingGroup>
    <template #title>{{ t('auth.otherSessions') }}</template>
    <template #subtitle>{{ t('auth.otherSessionsDescription') }}</template>

    <div>
      <Btn type="button" variant="destructive" @click.prevent="logOutOtherSessions">
        {{ t('auth.logOutOtherSessions') }}
      </Btn>
    </div>
  </SettingGroup>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { authService } from '@/services/authService'
import { useDialogBox } from '@/composables/useDialogBox'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { useMessageToaster } from '@/composables/useMessageToaster'

import Btn from '@/components/ui/form/Btn.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

const { t } = useI18n()
const { showConfirmDialog } = useDialogBox()
const { toastSuccess } = useMessageToaster()
const { handleHttpError } = useErrorHandler('dialog')

const logOutOtherSessions = async () => {
  if (!(await showConfirmDialog(t('auth.logOutOtherSessionsConfirm')))) {
    return
  }

  try {
    await authService.logOutOtherSessions()
    toastSuccess(t('auth.loggedOutOtherSessions'))
  } catch (error: unknown) {
    handleHttpError(error)
  }
}
</script>
