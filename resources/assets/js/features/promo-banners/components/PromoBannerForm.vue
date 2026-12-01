<template>
  <form
    ref="formRef"
    class="flex flex-col gap-6 rounded-md border border-k-fg-10 p-4"
    novalidate
    @keydown.esc="maybeClose"
    @submit.prevent="handleSubmit"
  >
    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.placement.label') }}</template>
        <SelectBox v-model="data.placement" :aria-label="t('promoBanners.placement.label')">
          <option value="about_modal">{{ t('promoBanners.placement.about') }}</option>
          <option value="footer_bar">{{ t('promoBanners.placement.footer') }}</option>
        </SelectBox>
      </FormRow>
    </div>

    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.field.title') }}</template>
        <TextInput
          v-koel-focus
          v-model="data.title"
          :aria-describedby="describedBy('title')"
          :aria-invalid="Boolean(displayedError('title'))"
          :aria-label="t('promoBanners.field.title')"
          maxlength="120"
          name="title"
        />
      </FormRow>
      <p v-if="displayedError('title')" :id="errorId('title')" class="text-sm text-k-danger">
        {{ displayedError('title') }}
      </p>
    </div>

    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.field.body') }}</template>
        <TextArea
          v-model="data.body"
          :aria-describedby="describedBy('body')"
          :aria-invalid="Boolean(displayedError('body'))"
          :aria-label="t('promoBanners.field.body')"
          maxlength="1000"
          name="body"
          rows="4"
        />
      </FormRow>
      <p v-if="displayedError('body')" :id="errorId('body')" class="text-sm text-k-danger">
        {{ displayedError('body') }}
      </p>
    </div>

    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.field.link') }}</template>
        <TextInput
          v-model="data.link_url"
          :aria-describedby="describedBy('link_url')"
          :aria-invalid="Boolean(displayedError('link_url'))"
          :aria-label="t('promoBanners.field.link')"
          name="link_url"
          type="url"
        />
      </FormRow>
      <p v-if="displayedError('link_url')" :id="errorId('link_url')" class="text-sm text-k-danger">
        {{ displayedError('link_url') }}
      </p>
    </div>

    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.field.linkLabel') }}</template>
        <TextInput
          v-model="data.link_label"
          :aria-describedby="describedBy('link_label')"
          :aria-invalid="Boolean(displayedError('link_label'))"
          :aria-label="t('promoBanners.field.linkLabel')"
          maxlength="60"
          name="link_label"
        />
      </FormRow>
      <p v-if="displayedError('link_label')" :id="errorId('link_label')" class="text-sm text-k-danger">
        {{ displayedError('link_label') }}
      </p>
    </div>

    <fieldset class="flex flex-col gap-2">
      <legend class="text-k-fg">{{ t('promoBanners.field.image') }}</legend>

      <div class="flex flex-wrap items-center gap-3">
        <img v-if="imageSrc" alt="" class="size-[72px] rounded-md bg-k-fg-5 object-contain p-1" :src="imageSrc" />

        <FileInput
          :accept="IMAGE_ACCEPT"
          :aria-describedby="describedBy('image')"
          :aria-invalid="Boolean(displayedError('image'))"
          :aria-label="t('promoBanners.field.image')"
          name="image"
          @change="handleImageFileChange"
        >
          {{ t('promoBanners.field.image') }}
        </FileInput>

        <button
          v-if="imageSrc"
          class="text-sm text-k-fg-70 underline hover:text-k-fg"
          type="button"
          @click="removeImage"
        >
          {{ t('promoBanners.removeImage') }}
        </button>
      </div>

      <p v-if="displayedError('image')" :id="errorId('image')" class="text-sm text-k-danger">
        {{ displayedError('image') }}
      </p>
    </fieldset>

    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.field.qr') }}</template>
        <SelectBox v-model="data.qr_mode" :aria-label="t('promoBanners.field.qr')">
          <option value="none">{{ t('promoBanners.field.qrNone') }}</option>
          <option value="generated">{{ t('promoBanners.field.qrGenerated') }}</option>
          <option value="uploaded">{{ t('promoBanners.field.qrUploaded') }}</option>
        </SelectBox>
      </FormRow>

      <img
        v-if="data.qr_mode === 'generated' && generatedQr"
        :alt="data.title"
        class="size-32 rounded-sm bg-white p-1"
        :src="generatedQr"
      />

      <p v-if="displayedError('qr_mode')" :id="errorId('qr_mode')" class="text-sm text-k-danger">
        {{ displayedError('qr_mode') }}
      </p>
    </div>

    <fieldset v-if="data.qr_mode === 'uploaded'" class="flex flex-col gap-2">
      <legend class="text-k-fg">{{ t('promoBanners.field.qrUploaded') }}</legend>

      <div class="flex flex-wrap items-center gap-3">
        <img v-if="qrImageSrc" :alt="data.title" class="size-32 rounded-sm bg-white p-1" :src="qrImageSrc" />

        <FileInput
          :accept="IMAGE_ACCEPT"
          :aria-describedby="describedBy('qr_image')"
          :aria-invalid="Boolean(displayedError('qr_image'))"
          :aria-label="t('promoBanners.field.qrUploaded')"
          name="qr_image"
          @change="handleQrFileChange"
        >
          {{ t('promoBanners.field.qrUploaded') }}
        </FileInput>

        <button
          v-if="qrImageSrc"
          class="text-sm text-k-fg-70 underline hover:text-k-fg"
          type="button"
          @click="removeQrImage"
        >
          {{ t('promoBanners.removeImage') }}
        </button>
      </div>

      <p v-if="displayedError('qr_image')" :id="errorId('qr_image')" class="text-sm text-k-danger">
        {{ displayedError('qr_image') }}
      </p>
    </fieldset>

    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.field.audience') }}</template>
        <SelectBox v-model="data.audience" :aria-label="t('promoBanners.field.audience')">
          <option value="all">{{ t('promoBanners.audience.all') }}</option>
          <option value="guests">{{ t('promoBanners.audience.guests') }}</option>
          <option value="authenticated">{{ t('promoBanners.audience.authenticated') }}</option>
        </SelectBox>
      </FormRow>
    </div>

    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.field.from') }}</template>
        <TextInput
          v-model="startsAtLocal"
          :aria-label="t('promoBanners.field.from')"
          name="starts_at"
          type="datetime-local"
        />
      </FormRow>
    </div>

    <div class="flex flex-col gap-1">
      <FormRow>
        <template #label>{{ t('promoBanners.field.until') }}</template>
        <TextInput
          v-model="endsAtLocal"
          :aria-describedby="describedBy('ends_at')"
          :aria-invalid="Boolean(displayedError('ends_at'))"
          :aria-label="t('promoBanners.field.until')"
          name="ends_at"
          type="datetime-local"
        />
      </FormRow>
      <p v-if="displayedError('ends_at')" :id="errorId('ends_at')" class="text-sm text-k-danger">
        {{ displayedError('ends_at') }}
      </p>
    </div>

    <div class="flex flex-col gap-3">
      <FormRow>
        <template #label>{{ t('promoBanners.field.enabled') }}</template>
        <CheckBox v-model="data.enabled" name="enabled" />
      </FormRow>

      <FormRow>
        <template #label>{{ t('promoBanners.field.dismissible') }}</template>
        <CheckBox v-model="data.dismissible" name="dismissible" />
      </FormRow>
    </div>

    <PromoBannerPreview :banner="draft" />

    <div class="flex flex-wrap gap-2">
      <Btn type="submit">{{ t('promoBanners.save') }}</Btn>
      <Btn type="button" variant="neutral" @click.prevent="maybeClose">{{ t('dialogs.cancel') }}</Btn>
    </div>
  </form>
</template>

<script lang="ts" setup>
import { computed, nextTick, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { useForm } from '@/composables/useForm'
import { useImageFileInput } from '@/composables/useImageFileInput'
import type { Banner } from '@/features/promo-banners/types'
import { IMAGE_ACCEPT, isAcceptableImageFile, validateBanner } from '@/features/promo-banners/utils/validateBanner'
import { useBannerQrCode } from '@/features/promo-banners/composables/useBannerQrCode'

import Btn from '@/components/ui/form/Btn.vue'
import CheckBox from '@/components/ui/form/CheckBox.vue'
import FileInput from '@/components/ui/form/FileInput.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import SelectBox from '@/components/ui/form/SelectBox.vue'
import TextArea from '@/components/ui/form/TextArea.vue'
import TextInput from '@/components/ui/form/TextInput.vue'

import PromoBannerPreview from '@/features/promo-banners/components/PromoBannerPreview.vue'

const props = defineProps<{ banner: Banner; errors?: Record<string, string> }>()

const emit = defineEmits<{ (e: 'save', banner: Banner): void; (e: 'cancel'): void }>()

const { t } = useI18n()

const uid = useId()
const formRef = ref<HTMLFormElement>()
const fieldErrors = ref<Record<string, string>>({})

const FIELD_ORDER = ['title', 'body', 'link_url', 'link_label', 'image', 'qr_mode', 'qr_image', 'starts_at', 'ends_at']

const FOCUS_TARGETS: Record<string, string> = {
  qr_mode: 'link_url',
}

const errorId = (field: string) => `${uid}-${field.replaceAll('_', '-')}-error`

const displayedError = (field: string) => fieldErrors.value[field] ?? props.errors?.[field]

const describedBy = (field: string) => (displayedError(field) ? errorId(field) : undefined)

const focusNamedField = (name: string) => {
  formRef.value?.querySelector<HTMLElement>(`[name="${name}"]`)?.focus()
}

const pad = (part: number) => String(part).padStart(2, '0')

const toLocalInput = (value: string | null) => {
  if (!value) {
    return ''
  }

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {
    return ''
  }

  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`
}

const toServerDateTime = (value: string) => (value ? value.slice(0, 16) : null)

interface BannerFields extends Omit<Banner, 'link_url' | 'link_label'> {
  link_url: string
  link_label: string
}

const toFields = (banner: Banner): BannerFields => ({
  ...banner,
  link_url: banner.link_url ?? '',
  link_label: banner.link_label ?? '',
})

const toBanner = (fields: BannerFields): Banner => ({
  ...fields,
  title: fields.title.trim(),
  body: fields.body.trim(),
  link_url: fields.link_url.trim() || null,
  link_label: fields.link_label.trim() || null,
})

const { data, handleSubmit, maybeClose } = useForm<BannerFields>({
  initialValues: toFields(props.banner),
  validator: async values => {
    const errors = validateBanner(toBanner(values), key => t(key))
    fieldErrors.value = errors

    const firstInvalidField = FIELD_ORDER.find(field => Boolean(errors[field]))

    if (firstInvalidField) {
      await nextTick()
      focusNamedField(FOCUS_TARGETS[firstInvalidField] ?? firstInvalidField)
    }

    return !firstInvalidField
  },
  onSubmit: async values => {
    emit('save', toBanner(values))
  },
  onClose: () => emit('cancel'),
  discardConfirmation: t('dialogs.discardChanges'),
})

const draft = computed(() => toBanner(data))

const { onImageInputChange } = useImageFileInput({
  onImageDataUrl: dataUrl => {
    data.image = dataUrl
  },
})

const { onImageInputChange: onQrImageInputChange } = useImageFileInput({
  onImageDataUrl: dataUrl => {
    data.qr_image = dataUrl
  },
})

const clearFieldError = (field: string) => {
  fieldErrors.value = Object.fromEntries(Object.entries(fieldErrors.value).filter(([key]) => key !== field))
}

const readImageFile = (event: Event) => {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]

  if (!file) {
    return null
  }

  if (!isAcceptableImageFile(file)) {
    input.value = ''
    return null
  }

  return input
}

const handleImageFileChange = (event: Event) => {
  if (!readImageFile(event)) {
    fieldErrors.value = { ...fieldErrors.value, image: t('promoBanners.error.image') }
    return
  }

  clearFieldError('image')
  onImageInputChange(event)
}

const handleQrFileChange = (event: Event) => {
  if (!readImageFile(event)) {
    fieldErrors.value = { ...fieldErrors.value, qr_image: t('promoBanners.error.image') }
    return
  }

  clearFieldError('qr_image')
  onQrImageInputChange(event)
}

const imageSrc = computed(() => (data.image?.startsWith('data:') ? data.image : (data.image_url ?? null)))

const qrImageSrc = computed(() => (data.qr_image?.startsWith('data:') ? data.qr_image : (data.qr_image_url ?? null)))

const { dataUrl: generatedQr } = useBannerQrCode(computed(() => (data.qr_mode === 'generated' ? data.link_url : null)))

const removeImage = () => {
  data.image = null
  data.image_url = null
}

const removeQrImage = () => {
  data.qr_image = null
  data.qr_image_url = null
}

const startsAtLocal = computed({
  get: () => toLocalInput(data.starts_at),
  set: value => {
    data.starts_at = toServerDateTime(value)
  },
})

const endsAtLocal = computed({
  get: () => toLocalInput(data.ends_at),
  set: value => {
    data.ends_at = toServerDateTime(value)
  },
})
</script>
