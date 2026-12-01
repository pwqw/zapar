<template>
  <Teleport to="body">
    <dialog
      ref="dialog"
      :aria-labelledby="titleId"
      aria-modal="true"
      class="m-auto max-h-[90vh] min-w-[320px] max-w-[calc(100vw-40px)] overflow-y-auto rounded-xl border border-k-fg-10 bg-k-bg p-0 text-k-fg shadow-2xl backdrop:bg-black/70"
      role="dialog"
      @cancel.prevent="requestClose"
    >
      <form class="flex flex-col gap-5 p-7" @submit.prevent="handleSubmit">
        <header class="flex flex-col gap-2">
          <h1 :id="titleId" ref="title" class="text-2xl font-semibold" tabindex="-1">
            {{ t('anonymous.consent.title') }}
          </h1>
          <p v-if="!configurationError" class="text-k-fg-70">{{ t('anonymous.consent.body') }}</p>
        </header>

        <AlertBox v-if="configurationError" role="alert" type="danger">
          <div class="flex flex-col items-start gap-3">
            <p>{{ t('anonymous.error.config') }}</p>
            <Btn
              :aria-busy="loadingConfiguration"
              :disabled="loadingConfiguration"
              variant="neutral"
              @click.prevent="retryConfiguration"
            >
              {{ t('ui.buttons.retry') }}
            </Btn>
          </div>
        </AlertBox>

        <ConsentAgreement
          ref="agreement"
          v-model:accepted="data.accepted"
          :configuration="configuration"
          :error="error"
          :legend="t('anonymous.consent.legend')"
        />

        <footer class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
          <Btn type="button" variant="neutral" :disabled="loading" @click.prevent="requestClose">
            {{ t('auth.cancel') }}
          </Btn>
          <Btn :aria-busy="loading" :disabled="submissionBlocked" type="submit">
            {{ loading ? t('anonymous.consent.starting') : t('anonymous.consent.submit') }}
          </Btn>
        </footer>
      </form>
    </dialog>
  </Teleport>
</template>

<script lang="ts" setup>
import { computed, nextTick, ref, useId, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useForm } from '@/composables/useForm'
import { useModalDialogs } from '@/composables/useModalDialogs'
import { getHttpErrorBody, isHttpError } from '@/services/http'
import { authService } from '@/services/authService'
import { legalLinksBlockSubmission } from '@/utils/consent'
import { forceReloadWindow } from '@/utils/helpers'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'
import { anonymousService } from '@/features/anonymous/services/anonymousService'

import Btn from '@/components/ui/form/Btn.vue'
import ConsentAgreement from '@/components/consent/ConsentAgreement.vue'
import AlertBox from '@/components/ui/AlertBox.vue'

const CONSENT_ERROR_KEYS = ['terms', 'privacy', 'consent']

const open = defineModel<boolean>('open', { default: false })

const { t } = useI18n()
const { showModalDialog } = useModalDialogs()

const uid = useId()
const titleId = `${uid}-title`

const dialog = ref<HTMLDialogElement>()
const title = ref<HTMLHeadingElement>()
const agreement = ref<InstanceType<typeof ConsentAgreement>>()
const error = ref<string | null>(null)

let previouslyFocused: HTMLElement | null = null

const configuration = computed(() => anonymousSessionStore.state.consentConfiguration)
const configurationError = computed(() => anonymousSessionStore.state.consentConfigurationError)
const loadingConfiguration = ref(false)

const { data, loading, handleSubmit } = useForm({
  initialValues: { accepted: false },
  validator: () => {
    if (!data.accepted) {
      error.value = t('consent.form.error.required')
      agreement.value?.focusFirstUnchecked()
      return false
    }

    error.value = null
    return true
  },
  onSubmit: async () =>
    await anonymousService.startListening({
      terms: data.accepted,
      privacy: data.accepted,
      locale: window.KOEL.locale,
    }),
  onSuccess: token => {
    authService.setTokensUsingCompositeToken(token)
    open.value = false
    forceReloadWindow()
  },
  onError: (submitError: unknown) => {
    const body = isHttpError(submitError) ? getHttpErrorBody(submitError) : undefined
    const errors = body?.errors ?? {}
    const consentMessages = CONSENT_ERROR_KEYS.flatMap(key => errors[key] ?? [])

    if (consentMessages.length) {
      error.value = consentMessages[0]
      agreement.value?.focusFirstUnchecked()
      return
    }

    error.value = typeof body?.message === 'string' ? body.message : t('anonymous.error.start')
  },
})

const submissionBlocked = computed(
  () =>
    loading.value ||
    loadingConfiguration.value ||
    configurationError.value ||
    !configuration.value ||
    legalLinksBlockSubmission(configuration.value),
)

const resetForm = () => {
  data.accepted = false
  error.value = null
}

const loadConfiguration = async () => {
  loadingConfiguration.value = true

  try {
    await anonymousSessionStore.loadConsentConfiguration()
  } finally {
    loadingConfiguration.value = false
  }
}

const retryConfiguration = async () => {
  await loadConfiguration()
}

const showDialog = async () => {
  previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null
  await loadConfiguration()
  await nextTick()

  if (!dialog.value || dialog.value.open) {
    return
  }

  showModalDialog(dialog.value)
  title.value?.focus()
}

const hideDialog = () => {
  if (dialog.value?.open) {
    dialog.value.close()
  }

  previouslyFocused?.focus()
  previouslyFocused = null
}

const requestClose = () => {
  if (loading.value) {
    return
  }

  open.value = false
}

watch(
  open,
  isOpen => {
    if (isOpen) {
      resetForm()
      void showDialog()
      return
    }

    hideDialog()
  },
  { immediate: true, flush: 'post' },
)
</script>
