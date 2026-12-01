<template>
  <dialog
    ref="dialog"
    :aria-labelledby="titleId"
    aria-modal="true"
    class="m-auto max-h-[90vh] min-w-[320px] max-w-[calc(100vw-40px)] overflow-y-auto rounded-xl border border-k-fg-10 bg-k-bg p-0 text-k-fg shadow-2xl backdrop:bg-black/70"
    role="dialog"
    @cancel.prevent
  >
    <form class="flex flex-col gap-5 p-7" @submit.prevent="handleSubmit">
      <header class="flex flex-col gap-2">
        <h1 :id="titleId" ref="title" class="text-2xl font-semibold" tabindex="-1">
          {{ t('consent.update.title') }}
        </h1>
        <p class="text-k-fg-70">{{ t('consent.update.body') }}</p>
      </header>

      <ConsentAgreement
        ref="agreement"
        v-model:accepted="data.accepted"
        :configuration="configuration"
        :error="error"
        :legend="t('consent.update.legend')"
      />

      <footer class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <Btn type="button" variant="neutral" @click.prevent="signOut">{{ t('consent.update.sign_out') }}</Btn>
        <Btn :disabled="loading || legalLinksBlockSubmission(configuration)" type="submit">
          {{ t('consent.update.accept') }}
        </Btn>
      </footer>
    </form>
  </dialog>
</template>

<script lang="ts" setup>
import { computed, nextTick, ref, useId, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useForm } from '@/composables/useForm'
import { useModalDialogs } from '@/composables/useModalDialogs'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { consentService } from '@/services/consentService'
import { consentStore } from '@/stores/consentStore'
import { eventBus } from '@/utils/eventBus'
import { getHttpErrorBody, isHttpError } from '@/services/http'
import { legalLinksBlockSubmission } from '@/utils/consent'

import Btn from '@/components/ui/form/Btn.vue'
import ConsentAgreement from '@/components/consent/ConsentAgreement.vue'

const CONSENT_ERROR_KEYS = ['terms', 'privacy', 'consent']

const { t } = useI18n()
const { showModalDialog } = useModalDialogs()
const { handleHttpError } = useErrorHandler('dialog')

const uid = useId()
const titleId = `${uid}-title`

const dialog = ref<HTMLDialogElement>()
const title = ref<HTMLHeadingElement>()
const agreement = ref<InstanceType<typeof ConsentAgreement>>()
const error = ref<string | null>(null)

let previouslyFocused: HTMLElement | null = null

const configuration = computed(() => consentStore.state.configuration)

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
  onSubmit: async () => {
    error.value = null

    await consentService.accept({
      terms: data.accepted,
      privacy: data.accepted,
    })
  },
  onSuccess: () => consentStore.markAccepted(),
  onError: (submitError: unknown) => {
    const body = isHttpError(submitError) ? getHttpErrorBody(submitError) : undefined
    const errors = body?.errors ?? {}
    const consentMessages = CONSENT_ERROR_KEYS.flatMap(key => errors[key] ?? [])

    if (consentMessages.length) {
      error.value = consentMessages[0]
      agreement.value?.focusFirstUnchecked()
      return
    }

    handleHttpError(submitError)
  },
})

const resetForm = () => {
  data.accepted = false
  error.value = null
}

const showDialog = async () => {
  await nextTick()

  if (!dialog.value || dialog.value.open) {
    return
  }

  previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null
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

const signOut = () => eventBus.emit('LOG_OUT')

watch(
  () => consentStore.state.gateOpen,
  open => {
    if (open) {
      resetForm()
      void showDialog()
      return
    }

    hideDialog()
  },
  { immediate: true, flush: 'post' },
)
</script>
