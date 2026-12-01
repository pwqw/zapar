<template>
  <div class="flex flex-col gap-6">
    <ParagraphSkeleton v-if="loadingSettings" />

    <AlertBox v-else-if="settingsError" role="alert" type="danger">
      <div class="flex flex-col items-start gap-3">
        <p>{{ t('notifications.unknownError') }}</p>
        <Btn variant="neutral" @click="loadPages">{{ t('ui.buttons.retry') }}</Btn>
      </div>
    </AlertBox>

    <SettingGroup v-else>
      <template #title>{{ t('embeddedPages.tab') }}</template>
      <template #subtitle>{{ t('embeddedPages.help') }}</template>

      <div class="flex flex-col gap-6">
        <ul v-if="data.pages.length" class="flex flex-col gap-3">
          <li
            v-for="(page, index) in data.pages"
            :key="`${page.slug}-${index}`"
            class="flex flex-col gap-3 rounded-md border border-k-fg-10 p-4 md:flex-row md:items-start md:justify-between"
          >
            <div class="flex min-w-0 flex-col gap-1">
              <p class="font-semibold text-k-fg">{{ page.title }}</p>
              <p class="text-sm text-k-fg-70">
                <code class="break-all">{{ page.slug }}</code>
              </p>
              <p v-if="page.embed_url" class="truncate text-sm text-k-fg-50">{{ page.embed_url }}</p>
              <p v-if="pageFieldError(Number(index))" class="text-sm text-k-danger">
                {{ pageFieldError(Number(index)) }}
              </p>
            </div>

            <div class="flex shrink-0 gap-2">
              <Btn
                variant="ghost"
                size="small"
                aria-haspopup="dialog"
                :aria-label="`${t('embeddedPages.edit')}: ${page.title}`"
                :disabled="loading"
                @click="startEditing(Number(index))"
              >
                <PencilIcon class="w-4 h-4" />
              </Btn>
              <Btn
                variant="ghost"
                size="small"
                :aria-label="`${t('embeddedPages.remove')}: ${page.title}`"
                :disabled="loading"
                @click="removePage(Number(index))"
              >
                <Trash2Icon class="w-4 h-4" />
              </Btn>
            </div>
          </li>
        </ul>

        <p v-else-if="!formOpen" class="text-k-fg-70">{{ t('embeddedPages.empty') }}</p>

        <EmbeddedPageForm
          v-if="formOpen"
          :key="formKey"
          :page="editingPage"
          :taken-slugs="takenSlugs"
          @submit="commitPage"
          @cancel="closeForm"
        />

        <Btn class="self-start" variant="neutral" :disabled="loading" aria-haspopup="dialog" @click="startAdding">
          {{ t('embeddedPages.add') }}
        </Btn>
      </div>

      <template #footer>
        <Btn :aria-busy="loading" :disabled="loading || formOpen" @click="savePages">
          {{ loading ? t('embeddedPages.saving') : t('embeddedPages.save') }}
        </Btn>
      </template>
    </SettingGroup>
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { PencilIcon, Trash2Icon } from 'lucide-vue-next'
import { useDialogBox } from '@/composables/useDialogBox'
import { useForm } from '@/composables/useForm'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { getHttpErrorBody, isHttpError } from '@/services/http'
import { logger } from '@/utils/logger'

import AlertBox from '@/components/ui/AlertBox.vue'
import Btn from '@/components/ui/form/Btn.vue'
import ParagraphSkeleton from '@/components/ui/ParagraphSkeleton.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

import EmbeddedPageForm from '@/features/embedded-pages/components/EmbeddedPageForm.vue'
import { embeddedPageService } from '@/features/embedded-pages/services/embeddedPagesService'
import type { EmbeddedPage } from '@/features/embedded-pages/services/embeddedPagesService'

interface EmbeddedPagesForm {
  pages: EmbeddedPage[]
}

const { t } = useI18n()
const { showConfirmDialog } = useDialogBox()
const { toastError, toastSuccess } = useMessageToaster()

const loadingSettings = ref(true)
const settingsError = ref(false)
const formOpen = ref(false)
const formKey = ref(0)
const editingPage = ref<EmbeddedPage | null>(null)
const editingIndex = ref<number | null>(null)
const pageErrors = ref<Record<string, string[]>>({})

const pageFieldError = (index: number) => {
  const prefix = `${index}.`
  const entry = Object.entries(pageErrors.value).find(([key]) => key.startsWith(prefix))
  return entry?.[1][0]
}

const applyPageErrors = (errors: Record<string, string[]>) => {
  const mapped: Record<string, string[]> = {}

  for (const [key, messages] of Object.entries(errors)) {
    const match = key.match(/^(?:pages\.)?(\d+)(?:\.(title|slug|embed_url|back_url))?$/)

    if (match) {
      mapped[`${match[1]}.${match[2] ?? 'page'}`] = messages
    }
  }

  pageErrors.value = mapped
}

const { data, loading, handleSubmit } = useForm<EmbeddedPagesForm>({
  initialValues: { pages: [] },
  onSubmit: async () => await embeddedPageService.updatePages(data.pages.map(page => ({ ...page }))),
  onSuccess: () => {
    pageErrors.value = {}
    toastSuccess(t('embeddedPages.saved'))
  },
  onError: (error: unknown) => {
    logger.error(error)

    const body = isHttpError(error) ? getHttpErrorBody(error) : undefined

    if (body?.errors) {
      applyPageErrors(body.errors)
    }

    toastError(t('embeddedPages.saveFailed'))
  },
})

const takenSlugs = computed(() => data.pages.filter((_, index) => index !== editingIndex.value).map(page => page.slug))

const closeForm = () => {
  formOpen.value = false
  editingPage.value = null
  editingIndex.value = null
}

const startAdding = () => {
  editingPage.value = null
  editingIndex.value = null
  formOpen.value = true
  formKey.value += 1
}

const startEditing = (index: number) => {
  editingPage.value = { ...data.pages[index] }
  editingIndex.value = index
  formOpen.value = true
  formKey.value += 1
}

const commitPage = (page: EmbeddedPage) => {
  if (editingIndex.value === null) {
    data.pages.push(page)
  } else {
    data.pages.splice(editingIndex.value, 1, page)
  }

  closeForm()
}

const removePage = async (index: number) => {
  if (!(await showConfirmDialog(t('embeddedPages.confirmRemove')))) {
    return
  }

  data.pages.splice(index, 1)
  pageErrors.value = {}

  if (editingIndex.value === index) {
    closeForm()
  } else if (editingIndex.value !== null && editingIndex.value > index) {
    editingIndex.value -= 1
  }
}

const savePages = async () => {
  if (loading.value) {
    return
  }

  if (!(await showConfirmDialog(t('embeddedPages.confirmSave')))) {
    return
  }

  await handleSubmit()
}

const loadPages = async () => {
  loadingSettings.value = true
  settingsError.value = false
  pageErrors.value = {}

  try {
    data.pages = await embeddedPageService.getPages()
  } catch (error: unknown) {
    logger.error(error)
    settingsError.value = true
  } finally {
    loadingSettings.value = false
  }
}

onMounted(loadPages)
</script>
