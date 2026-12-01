<template>
  <fieldset class="flex items-start gap-4 py-3" :data-testid="fieldTestId">
    <img :src="model ?? previewSrc" alt="" class="size-[100px] shrink-0 rounded-md bg-k-fg-5 object-contain p-1" />

    <div class="min-w-0 flex-1">
      <h4 :id="labelId" class="text-k-fg">{{ label }}</h4>
      <p :id="helpId" class="text-[.95rem] text-k-fg-50 text-pretty">{{ help }}</p>

      <p v-if="displayedError" :id="errorId" class="text-sm text-k-danger" :data-testid="errorTestId">
        {{ displayedError }}
      </p>

      <div class="mt-3 flex items-center gap-4">
        <label
          class="relative inline-flex cursor-pointer items-center rounded-md border border-k-fg-20 px-3 py-1.5 hover:bg-k-fg-10 has-focus-visible:outline-2 has-focus-visible:outline-k-highlight"
        >
          <input
            :id="inputId"
            :accept
            :aria-describedby="describedBy"
            :aria-invalid="Boolean(displayedError)"
            :aria-labelledby="`${changeId} ${labelId}`"
            :name
            class="sr-only"
            type="file"
            @change="onFileChange"
          />
          <span :id="changeId">{{ t('branding.change') }}</span>
        </label>

        <button
          v-if="canReset"
          :aria-label="`${t('branding.reset')} ${label}`"
          class="text-k-fg-70 hover:text-k-fg"
          :data-testid="resetTestId"
          type="button"
          @click.prevent="resetValue"
        >
          {{ t('branding.reset') }}
        </button>
      </div>
    </div>
  </fieldset>
</template>

<script lang="ts" setup>
import { computed, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { useImageFileInput } from '@/composables/useImageFileInput'

const props = withDefaults(
  defineProps<{
    label: string
    help: string
    name: string
    previewSrc: string
    hasCustomValue: boolean
    accept: string
    error?: string
    maxSizeInBytes?: number
  }>(),
  { maxSizeInBytes: 5 * 1024 * 1024 },
)

const model = defineModel<string | null>()

const { t } = useI18n()

const uid = useId()
const labelId = `${uid}-label`
const helpId = `${uid}-help`
const errorId = `${uid}-error`
const inputId = `${uid}-input`
const changeId = `${uid}-change`

const fieldTestId = computed(() => `branding-${props.name.replaceAll('_', '-')}`)
const errorTestId = computed(() => `branding-error-${props.name.replaceAll('_', '-')}`)
const resetTestId = computed(() => `branding-reset-${props.name.replaceAll('_', '-')}`)

const localError = ref('')
const displayedError = computed(() => localError.value || props.error || '')

const describedBy = computed(() => [helpId, displayedError.value ? errorId : ''].filter(Boolean).join(' '))

const canReset = computed(() => props.hasCustomValue || model.value !== null)

const { onImageInputChange } = useImageFileInput({
  onImageDataUrl: dataUrl => (model.value = dataUrl),
})

const matchesAcceptToken = (file: File, token: string) => {
  if (token.endsWith('/*')) {
    return file.type.toLowerCase().startsWith(token.slice(0, -1))
  }

  if (token.startsWith('.')) {
    return file.name.toLowerCase().endsWith(token)
  }

  return file.type.toLowerCase() === token
}

const isAcceptedFile = (file: File) => {
  const acceptedTypes = props.accept
    .split(',')
    .map(token => token.trim().toLowerCase())
    .filter(Boolean)

  return file.size <= props.maxSizeInBytes && acceptedTypes.some(token => matchesAcceptToken(file, token))
}

const onFileChange = (event: Event) => {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]

  if (!file) {
    return
  }

  if (!isAcceptedFile(file)) {
    localError.value = t('branding.invalidImage')
    input.value = ''
    return
  }

  localError.value = ''
  onImageInputChange(event)
}

const resetValue = () => {
  localError.value = ''
  model.value = null
}
</script>
