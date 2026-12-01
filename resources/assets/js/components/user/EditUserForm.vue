<template>
  <form name="edit-user" data-testid="edit-user-form" @submit.prevent="handleSubmit" @keydown.esc="maybeClose">
    <header>
      <h1>{{ t('users.edit') }}</h1>
    </header>

    <main class="space-y-5">
      <AlertBox v-if="user.sso_provider" type="info">
        {{ t('users.ssoLogin', { provider: user.sso_provider }) }}<br />
      </AlertBox>

      <AlertBox v-if="!isAdmin" type="info">
        {{ t('users.credentialsAdminOnly') }}
      </AlertBox>

      <FormRow>
        <template #label>{{ t('users.name') }}</template>
        <TextInput v-model="data.name" v-koel-focus name="name" required />
      </FormRow>
      <FormRow v-if="canEditCredentials">
        <template #label>{{ t('users.email') }}</template>
        <TextInput v-model="data.email" :readonly="user.sso_provider" name="email" required type="email" />
      </FormRow>
      <FormRow v-if="canEditCredentials && !user.sso_provider">
        <template #label>{{ t('users.password') }}</template>
        <PasswordField
          v-model="data.password"
          autocomplete="new-password"
          name="password"
          :placeholder="t('users.leaveBlankForNoChanges')"
        />
        <template #help>{{ t('users.passwordRequirements') }}</template>
      </FormRow>
      <RolePicker v-model="data.role" />
      <FormRow v-if="canManageVerifiedFlag">
        <label>
          <CheckBox v-model="data.verified" name="verified" />
          <span class="ml-2">{{ t('users.verified') }}</span>
        </label>
      </FormRow>
      <AlertBox v-if="user.is_prospect" type="info">
        {{ t('users.prospectCredentialsNotice') }}
      </AlertBox>
    </main>

    <footer>
      <Btn class="btn-update" :disabled="loading" type="submit">{{ t('users.update') }}</Btn>
      <Btn variant="neutral" class="btn-cancel" @click.prevent="maybeClose">{{ t('users.cancel') }}</Btn>
    </footer>
  </form>
</template>

<script lang="ts" setup>
import { pick } from 'lodash-es'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { UpdateUserData } from '@/stores/userStore'
import { userStore } from '@/stores/userStore'
import { useAuthorization } from '@/composables/useAuthorization'
import { useForm } from '@/composables/useForm'

import Btn from '@/components/ui/form/Btn.vue'
import AlertBox from '@/components/ui/AlertBox.vue'
import TextInput from '@/components/ui/form/TextInput.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import RolePicker from '@/components/user/RolePicker.vue'
import PasswordField from '@/components/ui/form/PasswordField.vue'
import CheckBox from '@/components/ui/form/CheckBox.vue'

const props = defineProps<{ user: User }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const { user } = props

const { t } = useI18n()
const { currentUser } = useAuthorization()

const isAdmin = computed(() => currentUser.value.role === 'admin')
const canEditCredentials = computed(() => isAdmin.value && !user.is_prospect)
const canManageVerifiedFlag = computed(() => isAdmin.value && !user.is_prospect)

const close = () => emit('close')

const { data, loading, handleSubmit, maybeClose } = useForm<UpdateUserData>({
  initialValues: {
    ...pick(user, 'name', 'email', 'role', 'verified'),
    password: '',
  },
  toast: {
    loading: t('users.savingUser'),
    success: t('users.updated'),
  },
  onSubmit: async data => {
    const formattedData = { ...data }

    if (!formattedData.password) {
      delete formattedData.password
    }

    if (!canManageVerifiedFlag.value) {
      delete formattedData.verified
    }

    await userStore.update(user, formattedData)
  },
  onSuccess: close,
  onClose: close,
})
</script>
