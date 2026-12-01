<template>
  <div class="flex flex-col gap-6">
    <ParagraphSkeleton v-if="loadingSettings" />

    <AlertBox v-else-if="unavailable" role="alert" type="danger">
      {{ t('removePlus.unavailable') }}
    </AlertBox>

    <AlertBox v-else-if="settingsError" role="alert" type="danger">
      <div class="flex flex-col items-start gap-3">
        <p>{{ t('removePlus.errors.load') }}</p>
        <Btn variant="neutral" @click="loadSettings">{{ t('ui.buttons.retry') }}</Btn>
      </div>
    </AlertBox>

    <form v-else class="md:w-2/3" @submit.prevent="handleSubmit">
      <SettingGroup>
        <template #title>{{ t('removePlus.title') }}</template>
        <template #subtitle>{{ t('removePlus.intro') }}</template>

        <div class="flex flex-col gap-8">
          <FormRow>
            <template #help>{{ t('removePlus.masterHelp') }}</template>
            <div class="flex items-center gap-2">
              <CheckBox v-model="data.remove_plus" name="remove_plus" />
              <span>{{ t('removePlus.master') }}</span>
            </div>
          </FormRow>

          <FormRow v-for="toggle in specificToggles" :key="toggle.key">
            <template #help>{{ t(toggle.help) }}</template>
            <div class="flex items-center gap-2">
              <CheckBox
                :disabled="data.remove_plus"
                :model-value="isSpecificToggleChecked(toggle.key)"
                :name="toggle.key"
                @update:model-value="value => setSpecificToggle(toggle.key, value)"
              />
              <span>{{ t(toggle.label) }}</span>
            </div>
          </FormRow>

          <AlertBox v-if="saveError" role="alert" type="danger">
            {{ t('removePlus.errors.save') }}
          </AlertBox>
        </div>

        <template #footer>
          <Btn type="submit" :disabled="loading">{{ t('ui.buttons.save') }}</Btn>
        </template>
      </SettingGroup>
    </form>
  </div>
</template>

<script lang="ts" setup>
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useForm } from '@/composables/useForm'
import { isHttpError } from '@/services/http'
import { logger } from '@/utils/logger'

import AlertBox from '@/components/ui/AlertBox.vue'
import Btn from '@/components/ui/form/Btn.vue'
import CheckBox from '@/components/ui/form/CheckBox.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import ParagraphSkeleton from '@/components/ui/ParagraphSkeleton.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

import { removePlusService } from '@/features/remove-plus/services/removePlusService'
import { applyUiFlags } from '@/features/remove-plus/utils/applyUiFlags'
import type { RemovePlusSettings, RemovePlusSettingsPayload } from '@/features/remove-plus/types'

type SpecificToggleKey = Exclude<keyof RemovePlusSettings, 'remove_plus'>

interface SpecificToggle {
  key: SpecificToggleKey
  label: string
  help: string
}

const specificToggles: SpecificToggle[] = [
  {
    key: 'hide_plus_prompts',
    label: 'removePlus.hidePlusPrompts',
    help: 'removePlus.hidePlusPromptsHelp',
  },
  {
    key: 'hide_attribution',
    label: 'removePlus.hideAttribution',
    help: 'removePlus.hideAttributionHelp',
  },
  {
    key: 'hide_sponsorship_bar',
    label: 'removePlus.hideSponsorshipBar',
    help: 'removePlus.hideSponsorshipBarHelp',
  },
]

const { t } = useI18n()

const loadingSettings = ref(true)
const settingsError = ref(false)
const unavailable = ref(false)
const saveError = ref(false)

const toForm = (payload: RemovePlusSettings): RemovePlusSettings => ({
  remove_plus: payload.remove_plus,
  hide_plus_prompts: payload.hide_plus_prompts,
  hide_attribution: payload.hide_attribution,
  hide_sponsorship_bar: payload.hide_sponsorship_bar,
})

const { data, loading, handleSubmit } = useForm<RemovePlusSettings>({
  initialValues: {
    remove_plus: false,
    hide_plus_prompts: false,
    hide_attribution: false,
    hide_sponsorship_bar: false,
  },
  toast: {
    loading: t('settings.saving'),
    success: t('removePlus.saved'),
  },
  onSubmit: async formData => await removePlusService.save(toForm(formData)),
  onSuccess: (payload: RemovePlusSettingsPayload) => {
    saveError.value = false
    applyUiFlags(payload.ui)
    Object.assign(data, toForm(payload))
  },
  onError: (error: unknown) => {
    logger.error(error)
    saveError.value = true
  },
})

const isSpecificToggleChecked = (key: SpecificToggleKey) => data.remove_plus || data[key]

const setSpecificToggle = (key: SpecificToggleKey, value: boolean | undefined) => {
  if (data.remove_plus) {
    return
  }

  data[key] = Boolean(value)
}

const loadSettings = async () => {
  loadingSettings.value = true
  settingsError.value = false
  unavailable.value = false

  try {
    const payload = await removePlusService.fetch()

    Object.assign(data, toForm(payload))
    applyUiFlags(payload.ui)
  } catch (error: unknown) {
    logger.error(error)

    if (isHttpError(error) && error.response.status === 403) {
      unavailable.value = true
      return
    }

    settingsError.value = true
  } finally {
    loadingSettings.value = false
  }
}

onMounted(loadSettings)
</script>
