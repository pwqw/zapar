<template>
  <div class="flex flex-col gap-6">
    <ParagraphSkeleton v-if="loadingSettings" />

    <AlertBox v-else-if="settingsError" role="alert" type="danger">
      <div class="flex flex-col items-start gap-3">
        <p>{{ t('notifications.unknownError') }}</p>
        <Btn variant="neutral" @click="loadSettings">{{ t('ui.buttons.retry') }}</Btn>
      </div>
    </AlertBox>

    <SettingGroup v-else>
      <template #title>{{ t('promoBanners.title') }}</template>
      <template #subtitle>{{ t('promoBanners.help') }}</template>

      <div class="flex flex-col gap-6">
        <ul v-if="data.banners.length" class="flex flex-col gap-3">
          <li
            v-for="(banner, index) in data.banners"
            :key="`${banner.id}-${index}`"
            class="flex flex-col gap-3 rounded-md border border-k-fg-10 p-4 md:flex-row md:items-start md:justify-between"
          >
            <div class="flex min-w-0 flex-col gap-1">
              <p class="break-words font-semibold text-k-fg">{{ banner.title }}</p>

              <p class="text-sm text-k-fg-70">
                {{ t('promoBanners.placement.label') }}: {{ placementLabel(banner.placement) }}
              </p>

              <p class="text-sm text-k-fg-70">
                <span class="rounded-full bg-k-fg-10 px-2 py-0.5 text-xs" :class="{ 'text-k-success': banner.enabled }">
                  {{ banner.enabled ? t('promoBanners.enabled') : t('promoBanners.disabled') }}
                </span>
              </p>

              <p class="text-sm text-k-fg-70">
                {{ t('promoBanners.field.audience') }}: {{ audienceLabel(banner.audience) }}
              </p>

              <p class="text-sm text-k-fg-70">{{ t('promoBanners.validity') }}: {{ validityLabel(banner) }}</p>

              <p v-if="rowError(Number(index))" class="text-sm text-k-danger">
                {{ rowError(Number(index)) }}
              </p>
            </div>

            <div class="flex shrink-0 gap-2">
              <Btn
                variant="ghost"
                size="small"
                :aria-label="`${t('promoBanners.edit')}: ${banner.title}`"
                :disabled="loading"
                @click="startEditing(Number(index))"
              >
                <PencilIcon class="w-4 h-4" />
              </Btn>

              <Btn
                variant="ghost"
                size="small"
                :aria-label="`${toggleLabel(banner)}: ${banner.title}`"
                :disabled="loading"
                @click="toggleEnabled(Number(index))"
              >
                <PowerIcon class="w-4 h-4" />
              </Btn>

              <Btn
                variant="ghost"
                size="small"
                :aria-label="`${t('promoBanners.delete')}: ${banner.title}`"
                :disabled="loading"
                @click="removeBanner(Number(index))"
              >
                <Trash2Icon class="w-4 h-4" />
              </Btn>
            </div>
          </li>
        </ul>

        <p v-else-if="!formOpen" class="text-k-fg-70">{{ t('promoBanners.empty') }}</p>

        <PromoBannerForm
          v-if="formOpen && editingBanner"
          :key="formKey"
          :banner="editingBanner"
          :errors="editingErrors"
          @save="commitBanner"
          @cancel="closeForm"
        />

        <Btn v-if="!formOpen" class="self-start" variant="neutral" :disabled="loading" @click="startAdding">
          {{ t('promoBanners.new') }}
        </Btn>
      </div>

      <template #footer>
        <Btn :aria-busy="loading" :disabled="loading || formOpen" @click="handleSubmit">
          {{ loading ? t('promoBanners.saving') : t('promoBanners.save') }}
        </Btn>
      </template>
    </SettingGroup>
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { PencilIcon, PowerIcon, Trash2Icon } from 'lucide-vue-next'
import { useDialogBox } from '@/composables/useDialogBox'
import { useForm } from '@/composables/useForm'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { getHttpErrorBody, isHttpError } from '@/services/http'
import { logger } from '@/utils/logger'
import { createEmptyBanner } from '@/features/promo-banners/types'
import type { Audience, Banner, Placement } from '@/features/promo-banners/types'
import type { PromoBannerSavePayload } from '@/features/promo-banners/services/promoBannerService'
import { promoBannerService } from '@/features/promo-banners/services/promoBannerService'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'
import { validateBanner } from '@/features/promo-banners/utils/validateBanner'

import AlertBox from '@/components/ui/AlertBox.vue'
import Btn from '@/components/ui/form/Btn.vue'
import ParagraphSkeleton from '@/components/ui/ParagraphSkeleton.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

import PromoBannerForm from '@/features/promo-banners/components/PromoBannerForm.vue'

interface PromoBannersForm {
  banners: Banner[]
}

const { t } = useI18n()
const { showConfirmDialog } = useDialogBox()
const { toastError, toastSuccess, toastWarning } = useMessageToaster()

const loadingSettings = ref(true)
const settingsError = ref(false)
const formOpen = ref(false)
const formKey = ref(0)
const editingBanner = ref<Banner | null>(null)
const editingIndex = ref<number | null>(null)
const bannerErrors = ref<Record<string, string>>({})

const placementLabel = (placement: Placement) =>
  placement === 'about_modal' ? t('promoBanners.placement.about') : t('promoBanners.placement.footer')

const audienceLabel = (audience: Audience) => t(`promoBanners.audience.${audience}`)

const toggleLabel = (banner: Banner) => (banner.enabled ? t('promoBanners.deactivate') : t('promoBanners.activate'))

const formatDateTime = (value: string | null) => (value ? new Date(value).toLocaleString() : '—')

const validityLabel = (banner: Banner) => `${formatDateTime(banner.starts_at)} – ${formatDateTime(banner.ends_at)}`

const rowError = (index: number) => {
  const prefix = `banners.${index}.`

  return Object.entries(bannerErrors.value).find(([key]) => key.startsWith(prefix))?.[1]
}

const editingErrors = computed<Record<string, string>>(() => {
  if (editingIndex.value === null) {
    return {}
  }

  const prefix = `banners.${editingIndex.value}.`

  return Object.fromEntries(
    Object.entries(bannerErrors.value)
      .filter(([key]) => key.startsWith(prefix))
      .map(([key, message]) => [key.slice(prefix.length), message]),
  )
})

function validateAll() {
  const errors: Record<string, string> = {}

  data.banners.forEach((banner, index) => {
    Object.entries(validateBanner(banner, key => t(key))).forEach(([field, message]) => {
      errors[`banners.${index}.${field}`] = message
    })
  })

  bannerErrors.value = errors

  return Object.keys(errors).length === 0
}

const { data, loading, handleSubmit } = useForm<PromoBannersForm>({
  initialValues: { banners: [] },
  validator: validateAll,
  onSubmit: async () => await promoBannerService.saveSettings(data.banners.map(banner => ({ ...banner }))),
  onSuccess: async (result: PromoBannerSavePayload) => {
    data.banners = result.banners
    bannerErrors.value = {}
    closeForm()

    await promoBannerStore.refresh()

    if (result.deactivatedIds.length) {
      toastWarning(t('promoBanners.onlyOneActive'))
      return
    }

    toastSuccess(t('promoBanners.saved'))
  },
  onError: (error: unknown) => {
    logger.error(error)

    const body = isHttpError(error) ? getHttpErrorBody(error) : undefined

    if (body?.errors) {
      bannerErrors.value = Object.fromEntries(
        Object.entries(body.errors).map(([key, messages]) => [
          key.startsWith('banners.') ? key : `banners.${key}`,
          messages[0] ?? '',
        ]),
      )
    }

    toastError(t('promoBanners.error.save'))
  },
})

function closeForm() {
  formOpen.value = false
  editingBanner.value = null
  editingIndex.value = null
}

const startAdding = () => {
  editingBanner.value = createEmptyBanner()
  editingIndex.value = null
  formOpen.value = true
  formKey.value += 1
}

const startEditing = (index: number) => {
  editingBanner.value = { ...data.banners[index] }
  editingIndex.value = index
  formOpen.value = true
  formKey.value += 1
}

const commitBanner = (banner: Banner) => {
  if (editingIndex.value === null) {
    data.banners.push(banner)
  } else {
    data.banners.splice(editingIndex.value, 1, banner)
  }

  bannerErrors.value = {}
  closeForm()
}

const toggleEnabled = (index: number) => {
  const banner = data.banners[index]
  banner.enabled = !banner.enabled

  if (!banner.enabled) {
    return
  }

  data.banners.forEach((other, otherIndex) => {
    if (otherIndex !== index && other.placement === banner.placement) {
      other.enabled = false
    }
  })
}

const removeBanner = async (index: number) => {
  if (!(await showConfirmDialog(t('promoBanners.deleteConfirm')))) {
    return
  }

  data.banners.splice(index, 1)
  bannerErrors.value = {}

  if (editingIndex.value === index) {
    closeForm()
  } else if (editingIndex.value !== null && editingIndex.value > index) {
    editingIndex.value -= 1
  }
}

const loadSettings = async () => {
  loadingSettings.value = true
  settingsError.value = false
  bannerErrors.value = {}

  try {
    const payload = await promoBannerService.getSettings()
    data.banners = payload.banners
  } catch (error: unknown) {
    logger.error(error)
    settingsError.value = true
  } finally {
    loadingSettings.value = false
  }
}

onMounted(loadSettings)
</script>
