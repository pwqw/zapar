<template>
  <div class="flex flex-col gap-6">
    <ParagraphSkeleton v-if="loadingSettings" />

    <AlertBox v-else-if="settingsError" role="alert" type="danger">
      <div class="flex flex-col items-start gap-3">
        <p>{{ t('notifications.unknownError') }}</p>
        <Btn variant="neutral" @click="load">{{ t('ui.buttons.retry') }}</Btn>
      </div>
    </AlertBox>

    <form v-else class="md:w-2/3" @submit.prevent="handleSubmit">
      <SettingGroup>
        <template #title>{{ t('branding.title') }}</template>

        <div class="flex flex-col gap-8">
          <div class="flex flex-col gap-1">
            <FormRow :cols="1">
              <template #label>{{ t('branding.name') }}</template>
              <TextInput
                id="brandingName"
                v-model="data.name"
                :aria-describedby="fieldError('name') ? errorId('name') : undefined"
                :aria-invalid="Boolean(fieldError('name'))"
                :aria-label="t('branding.name')"
                data-testid="branding-name"
                maxlength="100"
                name="name"
                required
              />
            </FormRow>
            <p
              v-if="fieldError('name')"
              :id="errorId('name')"
              class="text-sm text-k-danger"
              data-testid="branding-error-name"
            >
              {{ fieldError('name') }}
            </p>
          </div>

          <div class="flex flex-col gap-1">
            <FormRow :cols="1">
              <template #label>{{ t('branding.description') }}</template>
              <TextArea
                id="brandingDescription"
                v-model="data.description"
                :aria-describedby="fieldError('description') ? errorId('description') : undefined"
                :aria-invalid="Boolean(fieldError('description'))"
                :aria-label="t('branding.description')"
                data-testid="branding-description"
                maxlength="255"
                name="description"
              />
            </FormRow>
            <p
              v-if="fieldError('description')"
              :id="errorId('description')"
              class="text-sm text-k-danger"
              data-testid="branding-error-description"
            >
              {{ fieldError('description') }}
            </p>
          </div>

          <div class="grid gap-6 md:grid-cols-2">
            <BrandingImageInput
              v-model="data.logo"
              accept="image/png,image/jpeg,image/webp,image/svg+xml"
              :error="fieldError('logo')"
              :has-custom-value="hasCustom('logo')"
              :help="t('branding.logoHelp')"
              :label="t('branding.logo')"
              name="logo"
              :preview-src="previewSrc('logo')"
            />

            <BrandingImageInput
              v-model="data.cover"
              accept="image/png,image/jpeg,image/webp,image/svg+xml"
              :error="fieldError('cover')"
              :has-custom-value="hasCustom('cover')"
              :help="t('branding.coverHelp')"
              :label="t('branding.cover')"
              name="cover"
              :preview-src="previewSrc('cover')"
            />

            <BrandingImageInput
              v-model="data.favicon"
              accept=".ico,image/x-icon,image/vnd.microsoft.icon,image/png"
              :error="fieldError('favicon')"
              :has-custom-value="hasCustom('favicon')"
              :help="t('branding.faviconHelp')"
              :label="t('branding.favicon')"
              :max-size-in-bytes="512 * 1024"
              name="favicon"
              :preview-src="previewSrc('favicon')"
            />

            <BrandingImageInput
              v-model="data.shareImage"
              accept="image/png,image/jpeg,image/webp"
              :error="fieldError('share_image')"
              :has-custom-value="hasCustom('share_image')"
              :help="t('branding.shareImageHelp')"
              :label="t('branding.shareImage')"
              name="share_image"
              :preview-src="previewSrc('share_image')"
            />
          </div>

          <div class="flex flex-col gap-1">
            <FormRow :cols="1">
              <template #label>{{ t('branding.accentColor') }}</template>
              <div class="flex items-center gap-3">
                <TextInput
                  id="brandingAccentColor"
                  v-model="data.accentColor"
                  :aria-describedby="accentDescribedBy"
                  :aria-invalid="Boolean(fieldError('accent_color'))"
                  :aria-label="t('branding.accentColor')"
                  data-testid="branding-accent-color"
                  maxlength="7"
                  name="accent_color"
                />
                <span
                  aria-hidden="true"
                  class="size-8 shrink-0 rounded-sm border border-k-fg-10"
                  :style="{ backgroundColor: data.accentColor }"
                />
              </div>
              <template #help>
                <span :id="helpId('accent_color')">{{ t('branding.accentColorHelp') }}</span>
              </template>
            </FormRow>
            <p
              v-if="fieldError('accent_color')"
              :id="errorId('accent_color')"
              class="text-sm text-k-danger"
              data-testid="branding-error-accent-color"
            >
              {{ fieldError('accent_color') }}
            </p>
          </div>
        </div>

        <template #footer>
          <Btn type="submit" variant="highlight" :disabled="loading" data-testid="branding-save">
            {{ t('branding.save') }}
          </Btn>
        </template>
      </SettingGroup>
    </form>

    <ReloadPrompt v-model="showReloadPrompt" />
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { useBranding } from '@/composables/useBranding'
import { getHttpErrorMessage } from '@/composables/useErrorHandler'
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

import BrandingImageInput from '@/features/branding/components/BrandingImageInput.vue'
import ReloadPrompt from '@/features/branding/components/ReloadPrompt.vue'
import { getBrandingIdentity, saveBrandingIdentity } from '@/features/branding/services/brandingIdentityService'
import type { BrandingIdentity, BrandingIdentityPayload } from '@/features/branding/types'

type ImageFieldName = 'logo' | 'cover' | 'favicon' | 'share_image'

interface BrandingForm {
  name: string
  description: string
  accentColor: string
  logo: string | null
  cover: string | null
  favicon: string | null
  shareImage: string | null
}

const HEX_COLOR = /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i

const { t } = useI18n()
const { koelBirdCover, koelBirdLogo } = useBranding()
const { toastError, toastSuccess } = useMessageToaster()

const uid = useId()

const errorId = (key: string) => `${uid}-${key}-error`
const helpId = (key: string) => `${uid}-${key}-help`

const loadingSettings = ref(true)
const settingsError = ref(false)
const showReloadPrompt = ref(false)
const currentIdentity = ref<BrandingIdentity | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})

const fieldError = (key: string) => fieldErrors.value[key]?.[0]

const accentDescribedBy = computed(() =>
  [helpId('accent_color'), fieldError('accent_color') ? errorId('accent_color') : ''].filter(Boolean).join(' '),
)

const hasCustom = (field: ImageFieldName) => currentIdentity.value?.has_custom[field] ?? false

const fallbackPreview = (field: ImageFieldName) => {
  const fallbacks: Record<ImageFieldName, string> = {
    logo: koelBirdLogo,
    cover: koelBirdCover,
    favicon: `${window.KOEL.base_url}img/favicon.ico`,
    share_image: `${window.KOEL.base_url}img/icon.png`,
  }

  return fallbacks[field]
}

const previewSrc = (field: ImageFieldName) => {
  const identity = currentIdentity.value

  if (!identity || identity.has_custom[field]) {
    return fallbackPreview(field)
  }

  return identity[field]
}

const toForm = (identity: BrandingIdentity): BrandingForm => ({
  name: identity.name,
  description: identity.description ?? '',
  accentColor: identity.accent_color ?? '',
  logo: identity.has_custom.logo ? identity.logo : null,
  cover: identity.has_custom.cover ? identity.cover : null,
  favicon: identity.has_custom.favicon ? identity.favicon : null,
  shareImage: identity.has_custom.share_image ? identity.share_image : null,
})

const toPayload = (formData: BrandingForm): BrandingIdentityPayload => {
  const payload: BrandingIdentityPayload = {
    name: formData.name.trim(),
    description: formData.description.trim() || null,
    accent_color: formData.accentColor.trim() || null,
  }

  const identity = currentIdentity.value

  if (!identity) {
    return payload
  }

  const images: Array<[ImageFieldName, string | null]> = [
    ['logo', formData.logo],
    ['cover', formData.cover],
    ['favicon', formData.favicon],
    ['share_image', formData.shareImage],
  ]

  images.forEach(([field, value]) => {
    if (value === null) {
      if (identity.has_custom[field]) {
        payload[field] = null
      }

      return
    }

    if (value.startsWith('data:')) {
      payload[field] = value
    }
  })

  return payload
}

const { data, loading, handleSubmit } = useForm<BrandingForm>({
  initialValues: {
    name: '',
    description: '',
    accentColor: '',
    logo: null,
    cover: null,
    favicon: null,
    shareImage: null,
  },
  toast: {
    loading: t('branding.save'),
  },
  validator: formData => {
    fieldErrors.value = {}

    const accentColor = formData.accentColor.trim()

    if (accentColor && !HEX_COLOR.test(accentColor)) {
      fieldErrors.value = { accent_color: [t('branding.invalidColor')] }
      return false
    }

    return true
  },
  onSubmit: async formData => await saveBrandingIdentity(toPayload(formData)),
  onSuccess: () => {
    toastSuccess(t('branding.saved'))
    showReloadPrompt.value = true
  },
  onError: (error: unknown) => {
    fieldErrors.value = {}

    const body = isHttpError(error) ? getHttpErrorBody(error) : undefined
    const errors = body?.errors ?? {}

    if (Object.keys(errors).length > 0) {
      fieldErrors.value = errors
      return
    }

    logger.error(error)
    toastError(getHttpErrorMessage(error))
  },
})

const load = async () => {
  loadingSettings.value = true
  settingsError.value = false

  try {
    const identity = await getBrandingIdentity()
    currentIdentity.value = identity
    Object.assign(data, toForm(identity))
  } catch (error: unknown) {
    logger.error(error)
    settingsError.value = true
  } finally {
    loadingSettings.value = false
  }
}

onMounted(load)
</script>
