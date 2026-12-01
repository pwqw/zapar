<template>
  <dialog
    ref="dialog"
    :aria-labelledby="titleId"
    aria-modal="true"
    class="m-auto max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-xl border border-k-fg-10 bg-k-bg p-0 text-k-fg shadow-2xl backdrop:bg-black/70"
    role="dialog"
    @cancel.prevent="emit('cancel')"
  >
    <form ref="formRef" class="flex flex-col gap-6 p-7" @submit.prevent="handleSubmit">
      <header>
        <h1 :id="titleId" class="text-xl font-semibold">
          {{ isEditing ? t('embeddedPages.edit') : t('embeddedPages.add') }}
        </h1>
      </header>

      <main class="flex flex-col gap-6">
        <div class="flex flex-col gap-1">
          <FormRow>
            <template #label>{{ t('embeddedPages.title') }}</template>
            <TextInput
              v-model="data.title"
              :aria-describedby="describedBy('title')"
              :aria-invalid="Boolean(fieldError('title'))"
              :aria-label="t('embeddedPages.title')"
              name="title"
            />
          </FormRow>
          <p v-if="fieldError('title')" :id="errorId('title')" class="text-sm text-k-danger">
            {{ fieldError('title') }}
          </p>
        </div>

        <div class="flex flex-col gap-1">
          <FormRow>
            <template #label>{{ t('embeddedPages.slug') }}</template>
            <TextInput
              v-model="slug"
              :aria-describedby="describedBy('slug')"
              :aria-invalid="Boolean(fieldError('slug'))"
              :aria-label="t('embeddedPages.slug')"
              name="slug"
            />
          </FormRow>
          <p v-if="publicUrl" class="text-sm text-k-fg-70">
            {{ t('embeddedPages.publicUrl') }}:
            <code class="break-all">{{ publicUrl }}</code>
          </p>
          <p v-if="fieldError('slug')" :id="errorId('slug')" class="text-sm text-k-danger">
            {{ fieldError('slug') }}
          </p>
        </div>

        <div class="flex flex-col gap-1">
          <FormRow>
            <template #label>{{ t('embeddedPages.embedUrl') }}</template>
            <TextInput
              v-model="data.embed_url"
              :aria-describedby="describedBy('embed_url')"
              :aria-invalid="Boolean(fieldError('embed_url'))"
              :aria-label="t('embeddedPages.embedUrl')"
              name="embed_url"
            />
          </FormRow>
          <p v-if="fieldError('embed_url')" :id="errorId('embed_url')" class="text-sm text-k-danger">
            {{ fieldError('embed_url') }}
          </p>
        </div>

        <div class="flex flex-col gap-1">
          <FormRow>
            <template #label>{{ t('embeddedPages.backUrl') }}</template>
            <TextInput
              v-model="data.back_url"
              :aria-describedby="describedBy('back_url')"
              :aria-invalid="Boolean(fieldError('back_url'))"
              :aria-label="t('embeddedPages.backUrl')"
              name="back_url"
            />
          </FormRow>
          <p v-if="fieldError('back_url')" :id="errorId('back_url')" class="text-sm text-k-danger">
            {{ fieldError('back_url') }}
          </p>
        </div>
      </main>

      <footer class="flex flex-wrap items-center gap-2">
        <Btn type="submit">{{ isEditing ? t('ui.buttons.update') : t('ui.buttons.add') }}</Btn>
        <Btn type="button" variant="neutral" @click="emit('cancel')">{{ t('embeddedPages.cancel') }}</Btn>
      </footer>
    </form>
  </dialog>
</template>

<script lang="ts" setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'
import { useForm } from '@/composables/useForm'
import { useModalDialogs } from '@/composables/useModalDialogs'
import { clientUrl } from '@/utils/clientUrl'

import Btn from '@/components/ui/form/Btn.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import TextInput from '@/components/ui/form/TextInput.vue'

import type { EmbeddedPage } from '@/features/embedded-pages/services/embeddedPagesService'

interface EmbeddedPageFields {
  title: string
  slug: string
  embed_url: string
  back_url: string
}

const TITLE_MAX_LENGTH = 100
const SLUG_MAX_LENGTH = 100
const SLUG_PATTERN = /^[a-z0-9]+(?:-[a-z0-9]+)*$/
const FIELD_ORDER: Array<keyof EmbeddedPageFields> = ['title', 'slug', 'embed_url', 'back_url']

const props = defineProps<{ page?: EmbeddedPage | null; takenSlugs: string[] }>()
const emit = defineEmits<{ (e: 'submit', page: EmbeddedPage): void; (e: 'cancel'): void }>()

const { t } = useI18n()
const { showModalDialog } = useModalDialogs()

const uid = useId()
const titleId = `${uid}-title`
const formRef = ref<HTMLFormElement>()
const dialog = ref<HTMLDialogElement>()
const fieldErrors = ref<Record<string, string[]>>({})

let previouslyFocused: HTMLElement | null = null

const isEditing = computed(() => Boolean(props.page))

const errorId = (key: string) => `${uid}-${key.replaceAll('_', '-')}-error`

const fieldError = (key: string) => fieldErrors.value[key]?.[0]

const describedBy = (key: string) => (fieldError(key) ? errorId(key) : undefined)

const toFields = (page?: EmbeddedPage | null): EmbeddedPageFields => ({
  title: page?.title ?? '',
  slug: page?.slug ?? '',
  embed_url: page?.embed_url ?? '',
  back_url: page?.back_url ?? '',
})

const toPage = (fields: EmbeddedPageFields): EmbeddedPage => ({
  title: fields.title.trim(),
  slug: fields.slug.trim().toLowerCase(),
  embed_url: fields.embed_url.trim() || null,
  back_url: fields.back_url.trim() || null,
})

const isAbsoluteHttpUrl = (value: string) => {
  try {
    const url = new URL(value)
    return url.protocol === 'http:' || url.protocol === 'https:'
  } catch {
    return false
  }
}

const focusNamedField = (name: string) => {
  formRef.value?.querySelector<HTMLInputElement>(`[name="${name}"]`)?.focus()
}

const focusFirstInvalidField = async (errors: Record<string, string[]>) => {
  await nextTick()

  const firstInvalid = FIELD_ORDER.find(field => Boolean(errors[field]))

  if (firstInvalid) {
    focusNamedField(firstInvalid)
  }
}

const validate = async (fields: EmbeddedPageFields) => {
  const errors: Record<string, string[]> = {}

  const title = fields.title.trim()
  if (!title) {
    errors.title = [t('embeddedPages.errors.required')]
  } else if (title.length > TITLE_MAX_LENGTH) {
    errors.title = [t('embeddedPages.errors.tooLong', { max: TITLE_MAX_LENGTH })]
  }

  const slug = fields.slug.trim()
  if (!slug) {
    errors.slug = [t('embeddedPages.errors.required')]
  } else if (slug.length > SLUG_MAX_LENGTH) {
    errors.slug = [t('embeddedPages.errors.tooLong', { max: SLUG_MAX_LENGTH })]
  } else if (!SLUG_PATTERN.test(slug)) {
    errors.slug = [t('embeddedPages.errors.slugFormat')]
  } else if (props.takenSlugs.some(taken => taken.toLowerCase() === slug.toLowerCase())) {
    errors.slug = [t('embeddedPages.errors.slugDuplicate')]
  }

  for (const field of ['embed_url', 'back_url'] as const) {
    const value = fields[field].trim()
    if (value && !isAbsoluteHttpUrl(value)) {
      errors[field] = [t('embeddedPages.errors.urlInvalid')]
    }
  }

  fieldErrors.value = errors

  if (Object.keys(errors).length > 0) {
    await focusFirstInvalidField(errors)
    return false
  }

  return true
}

const { data, handleSubmit } = useForm<EmbeddedPageFields>({
  initialValues: toFields(props.page),
  validator: validate,
  onSubmit: async fields => {
    emit('submit', toPage(fields))
  },
})

const slug = computed({
  get: () => data.slug,
  set: value => {
    data.slug = String(value ?? '').toLowerCase()
  },
})

const publicUrl = computed(() => {
  const value = data.slug.trim()
  return value ? clientUrl(`/document/${value}`) : null
})

onMounted(() => {
  previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null

  if (!dialog.value) {
    return
  }

  showModalDialog(dialog.value)
  focusNamedField('title')
})

onBeforeUnmount(() => {
  if (dialog.value?.open) {
    dialog.value.close()
  }

  if (previouslyFocused?.isConnected) {
    previouslyFocused.focus()
  }

  previouslyFocused = null
})
</script>
