<template>
  <fieldset
    :aria-describedby="displayError ? errorId : undefined"
    :aria-invalid="displayError ? 'true' : undefined"
    class="flex flex-col gap-3"
  >
    <legend v-if="legend" class="mb-1 font-semibold text-k-fg">{{ legend }}</legend>

    <p v-if="displayError" :id="errorId" class="text-sm text-k-danger" role="alert">{{ displayError }}</p>

    <div class="flex items-start gap-2">
      <CheckBox :id="acceptedId" ref="acceptedInput" v-model="accepted" name="accepted" />
      <div class="flex min-w-0 flex-1 flex-col gap-0.5 sm:flex-row sm:flex-wrap sm:items-baseline sm:gap-x-1">
        <label class="cursor-pointer text-k-fg" :for="acceptedId">{{ t('consent.form.accept_all') }}</label>
        <template v-if="termsLink">
          <span aria-hidden="true" class="text-k-fg-50">—</span>
          <a class="text-k-highlight hover:text-k-fg" :href="termsLink" rel="noopener noreferrer" target="_blank">
            {{ t('consent.form.read_terms') }}
            <span class="sr-only"> {{ t('consent.opens_new_tab') }}</span>
          </a>
        </template>
        <template v-if="privacyLink">
          <span aria-hidden="true" class="text-k-fg-50">—</span>
          <a class="text-k-highlight hover:text-k-fg" :href="privacyLink" rel="noopener noreferrer" target="_blank">
            {{ t('consent.form.read_privacy') }}
            <span class="sr-only"> {{ t('consent.opens_new_tab') }}</span>
          </a>
        </template>
      </div>
    </div>
  </fieldset>
</template>

<script lang="ts" setup>
import { computed, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'

import CheckBox from '@/components/ui/form/CheckBox.vue'

const props = defineProps<{
  configuration: ConsentConfiguration | null
  error?: string | null
  legend?: string
}>()

const accepted = defineModel<boolean>('accepted', { default: false })

const { t } = useI18n()

const uid = useId()
const errorId = `${uid}-error`
const acceptedId = `${uid}-accepted`

const acceptedInput = ref<InstanceType<typeof CheckBox>>()

const termsLink = computed(() => {
  const link = props.configuration?.links.terms

  return link?.state === 'ok' ? link.url : null
})

const privacyLink = computed(() => {
  const link = props.configuration?.links.privacy

  return link?.state === 'ok' ? link.url : null
})

const linksError = computed(() => {
  const configuration = props.configuration

  if (!configuration || configuration.configured) {
    return null
  }

  const invalidDocuments = (['terms', 'privacy'] as const).filter(
    document => configuration.links[document].state === 'invalid',
  )

  if (!invalidDocuments.length) {
    return t('consent.form.error.links_missing')
  }

  return invalidDocuments
    .map(document => t('consent.form.error.invalid_link', { document: t(`consent.documents.${document}`) }))
    .join(' ')
})

const displayError = computed(() => props.error || linksError.value)

const focusFirstUnchecked = () => {
  if (!accepted.value) {
    acceptedInput.value?.el?.focus()
  }
}

defineExpose({ focusFirstUnchecked })
</script>
