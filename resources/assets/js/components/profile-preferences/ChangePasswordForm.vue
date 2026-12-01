<template>
  <form @submit.prevent="handleSubmit">
    <SettingGroup>
      <template #title>
        {{ currentUser.has_password ? t('preferences.changePassword') : t('preferences.setAPassword') }}
      </template>

      <AlertBox v-if="currentUser.sso_provider === 'Reverse Proxy'">
        {{ t('preferences.reverseProxyPasswordNotice') }}
      </AlertBox>

      <div v-else class="space-y-5 max-w-md">
        <FormRow v-if="currentUser.has_password">
          <template #label>{{ t('preferences.currentPassword') }}</template>
          <PasswordField
            v-model="data.current_password"
            autocomplete="current-password"
            data-testid="current-password"
            required
          />
        </FormRow>

        <FormRow>
          <template #label>{{ t('preferences.newPassword') }}</template>
          <PasswordField
            v-model="data.new_password"
            autocomplete="new-password"
            data-testid="new-password"
            minlength="10"
            required
          />
          <template #help>{{ t('preferences.passwordRequirements') }}</template>
        </FormRow>
      </div>

      <template v-if="currentUser.sso_provider !== 'Reverse Proxy'" #footer>
        <Btn :disabled="loading" type="submit">
          {{ currentUser.has_password ? t('preferences.updatePassword') : t('preferences.setPassword') }}
        </Btn>
        <span v-if="isDemo" class="text-[.95rem] opacity-70 ml-2">{{ t('preferences.demoNotice') }}</span>
      </template>
    </SettingGroup>
  </form>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { authService } from '@/services/authService'
import { useAuthorization } from '@/composables/useAuthorization'
import { useForm } from '@/composables/useForm'

import AlertBox from '@/components/ui/AlertBox.vue'
import Btn from '@/components/ui/form/Btn.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import PasswordField from '@/components/ui/form/PasswordField.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

const { currentUser } = useAuthorization()
const { t } = useI18n()

const isDemo = window.KOEL.is_demo

const { data, loading, handleSubmit } = useForm<{ current_password: string; new_password: string }>({
  initialValues: { current_password: '', new_password: '' },
  toast: {
    loading: t('preferences.updatingPassword'),
    success: t('preferences.passwordUpdated'),
  },
  onSubmit: async ({ current_password, new_password }) => {
    if (isDemo) {
      return
    }

    await authService.changePassword(currentUser.value.has_password ? current_password : undefined, new_password)
  },
  onSuccess: () => {
    currentUser.value.has_password = true
    data.current_password = ''
    data.new_password = ''
  },
})
</script>
