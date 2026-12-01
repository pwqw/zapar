<template>
  <SettingGroup class="md:w-2/3">
    <template #title>{{ t('consent.settings.history.title') }}</template>

    <div class="flex flex-col gap-4">
      <form class="flex flex-col gap-2 sm:flex-row sm:items-end" @submit.prevent="applyFilter">
        <FormRow class="flex-1">
          <template #label>{{ t('consent.settings.history.filter') }}</template>
          <TextInput
            v-model="filters.email"
            :aria-label="t('consent.settings.history.filter')"
            name="email"
            type="search"
          />
        </FormRow>
        <Btn :disabled="filtering" type="submit" variant="neutral">
          {{ t('consent.settings.history.search') }}
        </Btn>
      </form>

      <ParagraphSkeleton v-if="loading" :lines="3" />

      <AlertBox v-else-if="error" role="alert" type="danger">
        <div class="flex flex-col items-start gap-3">
          <p>{{ t('consent.settings.history.error') }}</p>
          <Btn variant="neutral" @click="load">{{ t('ui.buttons.retry') }}</Btn>
        </div>
      </AlertBox>

      <p v-else-if="!acceptances.length" class="text-k-fg-50">{{ t('consent.settings.history.empty') }}</p>

      <template v-else>
        <table class="hidden w-full text-left text-sm md:table">
          <thead class="text-k-fg-50">
            <tr class="border-b border-k-fg-5">
              <th class="py-2 pr-3 font-medium" scope="col">{{ t('consent.settings.history.account') }}</th>
              <th class="py-2 pr-3 font-medium" scope="col">{{ t('consent.settings.history.document') }}</th>
              <th class="py-2 pr-3 font-medium" scope="col">{{ t('consent.settings.history.version') }}</th>
              <th class="py-2 pr-3 font-medium" scope="col">{{ t('consent.settings.history.date') }}</th>
              <th class="py-2 font-medium" scope="col">{{ t('consent.settings.history.source') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-k-fg-5">
            <tr v-for="acceptance in acceptances" :key="acceptance.id">
              <td class="py-2 pr-3">{{ acceptance.account.email }}</td>
              <td class="py-2 pr-3">{{ documentLabel(acceptance.document) }}</td>
              <td class="py-2 pr-3">{{ acceptance.version ?? '—' }}</td>
              <td class="py-2 pr-3">{{ formatDate(acceptance.accepted_at) }}</td>
              <td class="py-2">{{ sourceLabel(acceptance.source) }}</td>
            </tr>
          </tbody>
        </table>

        <ul class="flex flex-col gap-3 md:hidden">
          <li v-for="acceptance in acceptances" :key="acceptance.id" class="rounded-md border border-k-fg-10 p-3">
            <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
              <dt class="text-k-fg-50">{{ t('consent.settings.history.account') }}</dt>
              <dd>{{ acceptance.account.email }}</dd>
              <dt class="text-k-fg-50">{{ t('consent.settings.history.document') }}</dt>
              <dd>{{ documentLabel(acceptance.document) }}</dd>
              <dt class="text-k-fg-50">{{ t('consent.settings.history.version') }}</dt>
              <dd>{{ acceptance.version ?? '—' }}</dd>
              <dt class="text-k-fg-50">{{ t('consent.settings.history.date') }}</dt>
              <dd>{{ formatDate(acceptance.accepted_at) }}</dd>
              <dt class="text-k-fg-50">{{ t('consent.settings.history.source') }}</dt>
              <dd>{{ sourceLabel(acceptance.source) }}</dd>
            </dl>
          </li>
        </ul>

        <div v-if="page.last_page > 1" class="flex items-center justify-between gap-3">
          <Btn
            :disabled="loading || page.current_page <= 1"
            size="small"
            variant="neutral"
            @click="goToPage(page.current_page - 1)"
          >
            {{ t('consent.settings.history.previous') }}
          </Btn>
          <span class="text-sm text-k-fg-50">
            {{ t('consent.settings.history.page', { page: page.current_page, last: page.last_page }) }}
          </span>
          <Btn
            :disabled="loading || page.current_page >= page.last_page"
            size="small"
            variant="neutral"
            @click="goToPage(page.current_page + 1)"
          >
            {{ t('consent.settings.history.next') }}
          </Btn>
        </div>
      </template>
    </div>
  </SettingGroup>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { consentService } from '@/services/consentService'
import { useForm } from '@/composables/useForm'
import { logger } from '@/utils/logger'

import AlertBox from '@/components/ui/AlertBox.vue'
import Btn from '@/components/ui/form/Btn.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import ParagraphSkeleton from '@/components/ui/ParagraphSkeleton.vue'
import TextInput from '@/components/ui/form/TextInput.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

const PER_PAGE = 20

const { t } = useI18n()

const result = ref<LegalAcceptancePage | null>(null)
const loading = ref(true)
const error = ref(false)

const acceptances = computed(() => result.value?.data ?? [])
const page = computed(() => ({
  current_page: result.value?.current_page ?? 1,
  last_page: result.value?.last_page ?? 1,
}))

const {
  data: filters,
  loading: filtering,
  handleSubmit: applyFilter,
} = useForm({
  initialValues: { email: '' },
  onSubmit: async () => {
    if (result.value) {
      result.value = { ...result.value, current_page: 1 }
    }

    await load()
  },
})

const load = async () => {
  loading.value = true
  error.value = false

  try {
    result.value = await consentService.getAcceptances({
      email: filters.email.trim() || undefined,
      page: page.value.current_page,
      per_page: PER_PAGE,
    })
  } catch (loadError: unknown) {
    logger.error(loadError)
    error.value = true
  } finally {
    loading.value = false
  }
}

const goToPage = async (target: number) => {
  if (!result.value) {
    return
  }

  result.value = { ...result.value, current_page: target }
  await load()
}

const formatDate = (value: string) => new Date(value).toLocaleString(window.KOEL.locale)
const documentLabel = (document: ConsentDocumentKey) => t(`consent.documents.${document}`)
const sourceLabel = (source: string) => t(`consent.sources.${source}`)

onMounted(load)
</script>
