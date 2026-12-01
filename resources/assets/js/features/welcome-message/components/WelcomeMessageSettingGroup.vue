<template>
  <div class="flex flex-col gap-6">
    <ParagraphSkeleton v-if="loadingSettings" />

    <AlertBox v-else-if="settingsError" role="alert" type="danger">
      <div class="flex flex-col items-start gap-3">
        <p>{{ t('welcomeMessage.errors.load') }}</p>
        <Btn variant="neutral" @click="loadSettings">{{ t('ui.buttons.retry') }}</Btn>
      </div>
    </AlertBox>

    <form v-else ref="formRef" class="md:w-2/3" @submit.prevent="handleSubmit">
      <SettingGroup>
        <template #title>{{ t('settings.welcomeMessage') }}</template>
        <template #subtitle>{{ t('welcomeMessage.help') }}</template>

        <div class="flex flex-col gap-8">
          <div class="flex flex-col gap-1">
            <FormRow>
              <template #label>{{ t('settings.welcomeMessageText') }}</template>
              <TextArea
                v-model="data.body"
                :aria-describedby="describedBy('body')"
                :aria-invalid="Boolean(fieldError('body'))"
                :aria-label="t('settings.welcomeMessageText')"
                name="body"
                :placeholder="t('settings.welcomeMessagePlaceholder')"
                rows="5"
              />
            </FormRow>
            <p v-if="fieldError('body')" :id="errorId('body')" class="text-sm text-k-danger">
              {{ fieldError('body') }}
            </p>
          </div>

          <section class="flex flex-col gap-3">
            <h3 class="text-lg font-semibold text-k-fg">{{ t('settings.welcomeMessageVariables') }}</h3>

            <ul class="flex flex-col gap-3" :aria-describedby="describedBy('variables')">
              <li
                v-for="(variable, index) in data.variables"
                :key="index"
                class="grid gap-3 md:grid-cols-[1fr_1fr_auto] md:items-start"
              >
                <div class="flex flex-col gap-1">
                  <TextInput
                    v-model="variable.name"
                    :aria-describedby="describedBy(`variables.${index}.name`)"
                    :aria-invalid="Boolean(fieldError(`variables.${index}.name`))"
                    :aria-label="t('settings.variableName')"
                    :name="variableInputName(index, 'name')"
                    :placeholder="t('settings.variableName')"
                  />
                  <p
                    v-if="fieldError(`variables.${index}.name`)"
                    :id="errorId(`variables.${index}.name`)"
                    class="text-sm text-k-danger"
                  >
                    {{ fieldError(`variables.${index}.name`) }}
                  </p>
                </div>

                <div class="flex flex-col gap-1">
                  <TextInput
                    v-model="variable.url"
                    :aria-describedby="describedBy(`variables.${index}.url`)"
                    :aria-invalid="Boolean(fieldError(`variables.${index}.url`))"
                    :aria-label="t('settings.variableUrl')"
                    :name="variableInputName(index, 'url')"
                    :placeholder="t('settings.variableUrl')"
                  />
                  <p
                    v-if="fieldError(`variables.${index}.url`)"
                    :id="errorId(`variables.${index}.url`)"
                    class="text-sm text-k-danger"
                  >
                    {{ fieldError(`variables.${index}.url`) }}
                  </p>
                </div>

                <Btn
                  variant="ghost"
                  :aria-label="`${t('settings.removeVariable')} ${variable.name || index + 1}`"
                  @click="removeVariable(index)"
                >
                  <Trash2Icon class="w-4 h-4" />
                </Btn>
              </li>
            </ul>

            <p v-if="fieldError('variables')" :id="errorId('variables')" class="text-sm text-k-danger">
              {{ fieldError('variables') }}
            </p>

            <Btn class="self-start" variant="neutral" @click="addVariable">{{ t('settings.addVariable') }}</Btn>
          </section>

          <section class="flex flex-col gap-2">
            <h3 class="text-lg font-semibold text-k-fg">{{ t('settings.templateVariablesReference') }}</h3>

            <p class="text-k-fg-70">
              {{ t('settings.welcomeMessageHelpPrefix') }}
              <code class="rounded-sm bg-k-fg-5 px-1.5 py-0.5 text-sm text-k-fg">{name}</code>
              {{ t('settings.welcomeMessageHelpSuffix') }}
            </p>

            <p v-if="!namedVariables.length" class="text-k-fg-50">{{ t('settings.noVariablesAdded') }}</p>

            <ul v-else class="flex flex-wrap gap-2">
              <li v-for="(name, index) in namedVariables" :key="index">
                <code class="rounded-sm bg-k-fg-5 px-1.5 py-0.5 text-sm text-k-fg">{{
                  variablePlaceholder(name)
                }}</code>
              </li>
            </ul>
          </section>
        </div>

        <template #footer>
          <Btn type="submit" :disabled="loading">{{ t('ui.buttons.save') }}</Btn>
        </template>
      </SettingGroup>
    </form>
  </div>
</template>

<script lang="ts" setup>
import { computed, nextTick, onMounted, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { Trash2Icon } from 'lucide-vue-next'
import { useForm } from '@/composables/useForm'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { getHttpErrorBody, isHttpError } from '@/services/http'
import { logger } from '@/utils/logger'

import AlertBox from '@/components/ui/AlertBox.vue'
import Btn from '@/components/ui/form/Btn.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import ParagraphSkeleton from '@/components/ui/ParagraphSkeleton.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'
import TextArea from '@/components/ui/form/TextArea.vue'
import TextInput from '@/components/ui/form/TextInput.vue'

import { useWelcomeMessage } from '@/features/welcome-message/composables/useWelcomeMessage'
import { welcomeMessageService } from '@/features/welcome-message/services/welcomeMessageService'
import type { WelcomeMessagePayload } from '@/features/welcome-message/types'

interface WelcomeMessageVariableForm {
  name: string
  url: string
}

interface WelcomeMessageForm {
  body: string
  variables: WelcomeMessageVariableForm[]
}

const { t } = useI18n()
const { toastError } = useMessageToaster()
const { refresh } = useWelcomeMessage()

const uid = useId()
const formRef = ref<HTMLFormElement>()

const loadingSettings = ref(true)
const settingsError = ref(false)
const fieldErrors = ref<Record<string, string[]>>({})

const errorId = (key: string) => `${uid}-${key.replaceAll('.', '-')}-error`

const fieldError = (key: string) => fieldErrors.value[key]?.[0]

const describedBy = (key: string) => (fieldError(key) ? errorId(key) : undefined)

const variableInputName = (index: number, field: 'name' | 'url') => `variable-${field}-${index}`

const variablePlaceholder = (name: string) => `{${name}}`

const toForm = (payload: WelcomeMessagePayload): WelcomeMessageForm => ({
  body: payload.body ?? '',
  variables: (payload.variables ?? []).map(variable => ({ name: variable.name, url: variable.url ?? '' })),
})

const toPayload = (formData: WelcomeMessageForm): WelcomeMessagePayload => ({
  body: formData.body.trim() || null,
  variables: formData.variables.map(({ name, url }) => ({
    name: name.trim(),
    url: url.trim() || null,
  })),
})

const focusNamedField = (name: string) => {
  formRef.value?.querySelector<HTMLInputElement | HTMLTextAreaElement>(`[name="${name}"]`)?.focus()
}

const isKnownFieldKey = (key: string) =>
  key === 'body' || key === 'variables' || /^variables\.\d+\.(name|url)$/.test(key)

const pickKnownFieldErrors = (errors: Record<string, string[]>) =>
  Object.fromEntries(Object.entries(errors).filter(([key]) => isKnownFieldKey(key)))

const { data, loading, handleSubmit } = useForm<WelcomeMessageForm>({
  initialValues: {
    body: '',
    variables: [],
  },
  toast: {
    loading: t('settings.saving'),
    success: t('settings.welcomeMessageUpdated'),
  },
  onSubmit: async formData => await welcomeMessageService.save(toPayload(formData)),
  onSuccess: async () => await refresh(),
  onError: async (error: unknown) => {
    fieldErrors.value = {}

    const body = isHttpError(error) ? getHttpErrorBody(error) : undefined
    const knownErrors = pickKnownFieldErrors(body?.errors ?? {})

    if (Object.keys(knownErrors).length > 0) {
      fieldErrors.value = knownErrors
      await focusFirstInvalidField()
      return
    }

    logger.error(error)

    toastError({
      content: t('welcomeMessage.errors.save'),
      actions: [{ label: t('ui.buttons.retry'), handler: () => handleSubmit(), primary: true }],
    })
  },
})

const focusFirstInvalidField = async () => {
  await nextTick()

  if (fieldError('body')) {
    focusNamedField('body')
    return
  }

  for (let index = 0; index < data.variables.length; index += 1) {
    if (fieldError(`variables.${index}.name`)) {
      focusNamedField(variableInputName(index, 'name'))
      return
    }

    if (fieldError(`variables.${index}.url`)) {
      focusNamedField(variableInputName(index, 'url'))
      return
    }
  }
}

const namedVariables = computed(() =>
  data.variables.map(variable => variable.name.trim()).filter(name => name.length > 0),
)

const addVariable = () => {
  data.variables.push({ name: '', url: '' })
}

const removeVariable = (index: number) => {
  data.variables.splice(index, 1)
  fieldErrors.value = {}
}

const loadSettings = async () => {
  loadingSettings.value = true
  settingsError.value = false

  try {
    Object.assign(data, toForm(await welcomeMessageService.fetch()))
  } catch (error: unknown) {
    logger.error(error)
    settingsError.value = true
    toastError(t('welcomeMessage.errors.load'))
  } finally {
    loadingSettings.value = false
  }
}

onMounted(loadSettings)
</script>
