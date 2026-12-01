<template>
  <div class="flex min-h-screen flex-col items-center justify-center py-8">
    <form
      v-if="userProspect"
      autocomplete="off"
      class="flex w-full flex-col space-y-5 rounded-lg p-7 sm:w-[320px] sm:bg-k-fg-10"
      @submit.prevent="handleSubmit"
    >
      <header class="mb-4">{{ t('content.invitation.welcomeInvitation') }}</header>

      <FormRow>
        <template #label>{{ t('content.invitation.yourEmail') }}</template>
        <TextInput v-model="userProspect.email" disabled />
      </FormRow>

      <FormRow>
        <template #label>{{ t('content.invitation.yourName') }}</template>
        <TextInput
          v-model="data.name"
          v-koel-focus
          data-testid="name"
          :placeholder="t('form.placeholders.erne')"
          required
        />
      </FormRow>

      <FormRow>
        <template #label>{{ t('content.invitation.password') }}</template>
        <PasswordField v-model="data.password" data-testid="password" required />
        <template #help>{{ t('content.invitation.passwordMinRequirements') }}</template>
      </FormRow>

      <ConsentAgreement
        ref="agreement"
        v-model:accepted="data.accepted"
        :configuration="configuration"
        :error="consentError"
        :legend="t('consent.form.legend')"
      />

      <FormRow>
        <Btn
          :disabled="loading || legalLinksBlockSubmission(configuration)"
          class="w-full"
          data-testid="submit"
          type="submit"
        >
          {{ t('content.invitation.acceptLogin') }}
        </Btn>
      </FormRow>

      <HookSlot :context="{ email: userProspect.email }" name="accept-invitation-form.footer" />
    </form>
  </div>
</template>

<script lang="ts" setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useForm } from '@/composables/useForm'
import { consentService } from '@/services/consentService'
import { getHttpErrorBody, isHttpError } from '@/services/http'
import { invitationService } from '@/services/invitationService'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { useRouter } from '@/composables/useRouter'
import { legalLinksBlockSubmission } from '@/utils/consent'

import Btn from '@/components/ui/form/Btn.vue'
import PasswordField from '@/components/ui/form/PasswordField.vue'
import TextInput from '@/components/ui/form/TextInput.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import HookSlot from '@/components/utils/HookSlot.vue'
import ConsentAgreement from '@/components/consent/ConsentAgreement.vue'

const CONSENT_ERROR_KEYS = ['accept_terms', 'accept_privacy', 'consent']

const { t } = useI18n()
const { getRouteParam } = useRouter()
const { handleHttpError } = useErrorHandler('dialog')

const configuration = ref<ConsentConfiguration | null>(null)
const consentError = ref<string | null>(null)
const userProspect = ref<User>()
const agreement = ref<InstanceType<typeof ConsentAgreement>>()

const token = String(getRouteParam('token')!)

const { data, loading, handleSubmit } = useForm({
  initialValues: {
    name: '',
    password: '',
    accepted: false,
  },
  validator: () => {
    if (!data.accepted) {
      consentError.value = t('consent.form.error.required')
      agreement.value?.focusFirstUnchecked()
      return false
    }

    consentError.value = null
    return true
  },
  onSubmit: async () => {
    await invitationService.accept(token, data.name, data.password, {
      accept_terms: data.accepted,
      accept_privacy: data.accepted,
    })

    window.location.href = '/'
  },
  onError: (error: unknown) => {
    const body = isHttpError(error) ? getHttpErrorBody(error) : undefined
    const errors = body?.errors ?? {}
    const consentMessages = CONSENT_ERROR_KEYS.flatMap(key => errors[key] ?? [])

    if (consentMessages.length) {
      consentError.value = consentMessages[0]
      agreement.value?.focusFirstUnchecked()
      return
    }

    handleHttpError(error)
  },
})

onMounted(async () => {
  const [prospectResult, configurationResult] = await Promise.allSettled([
    invitationService.getUserProspect(token),
    consentService.getConfiguration(),
  ])

  if (prospectResult.status === 'fulfilled') {
    userProspect.value = prospectResult.value
  } else {
    handleHttpError(prospectResult.reason, { 404: t('content.invitation.invalidInvite') })
  }

  if (configurationResult.status === 'fulfilled' && typeof configurationResult.value?.configured === 'boolean') {
    configuration.value = configurationResult.value
  }
})
</script>
