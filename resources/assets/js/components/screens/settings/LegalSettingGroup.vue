<template>
  <div class="flex flex-col gap-10">
    <ParagraphSkeleton v-if="loadingSettings" />

    <AlertBox v-else-if="settingsError" role="alert" type="danger">
      <div class="flex flex-col items-start gap-3">
        <p>{{ t('consent.settings.error') }}</p>
        <Btn variant="neutral" @click="loadSettings">{{ t('ui.buttons.retry') }}</Btn>
      </div>
    </AlertBox>

    <form v-else class="md:w-2/3" @submit.prevent="handleSubmit">
      <SettingGroup>
        <div class="flex flex-col gap-6">
          <section class="flex flex-col gap-3">
            <h3 class="text-lg font-semibold text-k-fg">{{ t('consent.settings.links.title') }}</h3>

            <FormRow>
              <template #label>{{ t('consent.settings.links.terms') }}</template>
              <TextInput
                v-model="data.terms_url"
                :aria-describedby="fieldErrors.terms_url?.length ? termsUrlErrorId : undefined"
                :aria-invalid="Boolean(fieldErrors.terms_url?.length)"
                :aria-label="t('consent.settings.links.terms')"
                name="terms_url"
                :placeholder="effective?.links.terms.url ?? ''"
              />
              <template #help>{{ t('consent.settings.links.help') }}</template>
            </FormRow>
            <p v-if="fieldErrors.terms_url?.length" :id="termsUrlErrorId" class="text-sm text-k-danger">
              {{ fieldErrors.terms_url[0] }}
            </p>

            <FormRow>
              <template #label>{{ t('consent.settings.links.privacy') }}</template>
              <TextInput
                v-model="data.privacy_url"
                :aria-describedby="fieldErrors.privacy_url?.length ? privacyUrlErrorId : undefined"
                :aria-invalid="Boolean(fieldErrors.privacy_url?.length)"
                :aria-label="t('consent.settings.links.privacy')"
                name="privacy_url"
                :placeholder="effective?.links.privacy.url ?? ''"
              />
              <template #help>{{ t('consent.settings.links.help') }}</template>
            </FormRow>
            <p v-if="fieldErrors.privacy_url?.length" :id="privacyUrlErrorId" class="text-sm text-k-danger">
              {{ fieldErrors.privacy_url[0] }}
            </p>
          </section>

          <section class="flex flex-col gap-3">
            <h3 class="text-lg font-semibold text-k-fg">{{ t('consent.settings.texts.title') }}</h3>

            <FormRow>
              <template #label>{{ t('consent.settings.texts.terms') }}</template>
              <TextArea
                v-model="data.terms_text"
                :aria-label="t('consent.settings.texts.terms')"
                name="terms_text"
                :placeholder="t('consent.form.terms')"
                rows="3"
              />
            </FormRow>

            <FormRow>
              <template #label>{{ t('consent.settings.texts.privacy') }}</template>
              <TextArea
                v-model="data.privacy_text"
                :aria-label="t('consent.settings.texts.privacy')"
                name="privacy_text"
                :placeholder="t('consent.form.privacy')"
                rows="3"
              />
            </FormRow>

            <FormRow>
              <template #label>{{ t('consent.settings.texts.version') }}</template>
              <TextInput
                v-model="data.version"
                :aria-label="t('consent.settings.texts.version')"
                name="version"
                :placeholder="effective?.version ?? ''"
              />
              <template #help>{{ t('consent.settings.texts.version_help') }}</template>
            </FormRow>
          </section>
        </div>

        <template #footer>
          <Btn type="submit" :disabled="loading">{{ t('ui.buttons.save') }}</Btn>
        </template>
      </SettingGroup>
    </form>

    <LegalAcceptanceHistory />
  </div>
</template>

<script lang="ts" setup>
import { onMounted, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { consentService } from '@/services/consentService'
import { getHttpErrorBody, isHttpError } from '@/services/http'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { useForm } from '@/composables/useForm'
import { logger } from '@/utils/logger'

import AlertBox from '@/components/ui/AlertBox.vue'
import Btn from '@/components/ui/form/Btn.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import ParagraphSkeleton from '@/components/ui/ParagraphSkeleton.vue'
import TextArea from '@/components/ui/form/TextArea.vue'
import TextInput from '@/components/ui/form/TextInput.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'
import LegalAcceptanceHistory from '@/components/screens/settings/LegalAcceptanceHistory.vue'

interface LegalSettingsForm {
  terms_url: string
  privacy_url: string
  terms_text: string
  privacy_text: string
  version: string
}

const { t } = useI18n()
const { handleHttpError } = useErrorHandler('dialog')

const uid = useId()
const termsUrlErrorId = `${uid}-terms-url-error`
const privacyUrlErrorId = `${uid}-privacy-url-error`

const fieldErrors = ref<Record<string, string[]>>({})
const loadingSettings = ref(true)
const settingsError = ref(false)
const effective = ref<ConsentConfiguration | null>(null)

const toForm = (settings: LegalSettings): LegalSettingsForm => ({
  terms_url: settings.terms_url ?? '',
  privacy_url: settings.privacy_url ?? '',
  terms_text: settings.terms_text ?? '',
  privacy_text: settings.privacy_text ?? '',
  version: settings.version ?? '',
})

const toPayload = (formData: LegalSettingsForm): LegalSettings => {
  const clean = (value: string) => (value.trim() ? value.trim() : null)

  return {
    terms_url: clean(formData.terms_url),
    privacy_url: clean(formData.privacy_url),
    terms_text: clean(formData.terms_text),
    privacy_text: clean(formData.privacy_text),
    version: clean(formData.version),
  }
}

const { data, loading, handleSubmit } = useForm<LegalSettingsForm>({
  initialValues: {
    terms_url: '',
    privacy_url: '',
    terms_text: '',
    privacy_text: '',
    version: '',
  },
  toast: {
    loading: t('settings.saving'),
    success: t('settings.saved'),
  },
  onSubmit: async formData => {
    fieldErrors.value = {}

    return await consentService.updateLegalSettings(toPayload(formData))
  },
  onSuccess: response => {
    effective.value = response.effective
    Object.assign(data, toForm(response.settings))
  },
  onError: (error: unknown) => {
    const body = isHttpError(error) ? getHttpErrorBody(error) : undefined
    const errors = body?.errors ?? {}

    if (errors.terms_url?.length || errors.privacy_url?.length) {
      fieldErrors.value = errors
      return
    }

    handleHttpError(error)
  },
})

const loadSettings = async () => {
  loadingSettings.value = true
  settingsError.value = false

  try {
    const response = await consentService.getLegalSettings()

    effective.value = response.effective
    Object.assign(data, toForm(response.settings))
  } catch (error: unknown) {
    logger.error(error)
    settingsError.value = true
  } finally {
    loadingSettings.value = false
  }
}

onMounted(loadSettings)
</script>
