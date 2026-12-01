<template>
  <div v-koel-focus class="md:w-[560px]" tabindex="0" @keydown.esc="close">
    <header class="items-center gap-4">
      <h1 class="flex-1">{{ t('ui.visualizer.title') }}</h1>
      <Btn bordered variant="ghost" @click="fileInput?.click()">{{ t('ui.buttons.import') }}</Btn>
      <input
        ref="fileInput"
        accept=".milk"
        :aria-label="t('ui.visualizer.presetFiles')"
        class="hidden"
        multiple
        type="file"
        @change="importPresets"
      />
      <button
        class="w-8 h-8 inline-grid place-items-center rounded-full text-k-fg-70 hover:text-k-fg hover:bg-k-fg-5"
        type="button"
        @click="close"
      >
        <XIcon :size="16" />
        <span class="sr-only">{{ t('ui.buttons.close') }}</span>
      </button>
    </header>

    <main class="flex flex-col gap-4">
      <i18n-t keypath="ui.visualizer.savedLocally" class="text-k-fg-50 text-sm" scope="global" tag="p">
        <template #link>
          <a
            :href="PRESET_DOWNLOAD_URL"
            class="inline-flex items-center gap-1 text-k-highlight hover:text-k-fg"
            target="_blank"
          >
            {{ t('ui.visualizer.here') }}
            <ExternalLinkIcon :size="12" /> </a
          >.
        </template>
      </i18n-t>

      <TextInput
        v-if="state.names.length"
        v-model="keywords"
        :aria-label="t('ui.visualizer.searchPresets')"
        :placeholder="t('ui.tooltips.search')"
        type="search"
      />

      <ul v-if="shownNames.length" class="max-h-[50vh] overflow-auto">
        <MilkdropPresetListItem v-for="name in shownNames" :key="name" :name />
      </ul>
      <p v-else class="text-k-fg-50">
        {{ state.names.length ? t('ui.visualizer.noMatch') : t('ui.visualizer.noPresets') }}
      </p>

      <p v-if="matchingNames.length > shownNames.length" class="text-k-fg-50 text-sm">
        {{
          t('ui.visualizer.showingCount', {
            shown: shownNames.length,
            total: matchingNames.length.toLocaleString(),
          })
        }}
      </p>
    </main>
  </div>
</template>

<script lang="ts" setup>
import { ExternalLinkIcon, XIcon } from 'lucide-vue-next'
import { computed, ref, toRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { milkdropPresetStore } from '@/stores/milkdropPresetStore'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { useFuzzySearch } from '@/composables/useFuzzySearch'
import { pluralize } from '@/utils/formatters'

import Btn from '@/components/ui/form/Btn.vue'
import TextInput from '@/components/ui/form/TextInput.vue'
import MilkdropPresetListItem from '@/components/visualizer/MilkdropPresetListItem.vue'

const emit = defineEmits<{ (e: 'close'): void }>()

const PRESET_DOWNLOAD_URL = 'https://github.com/projectM-visualizer/presets-cream-of-the-crop'
const SHOWN_LIMIT = 200

const { t } = useI18n()
const { state } = milkdropPresetStore
const { toastSuccess, toastWarning } = useMessageToaster()

const keywords = ref('')
const fileInput = ref<HTMLInputElement>()

const fuzzy = useFuzzySearch(toRef(state, 'names'), [])

const matchingNames = computed(() => {
  const names = state.names

  return keywords.value.trim() ? fuzzy.search(keywords.value) : names
})

const shownNames = computed(() => matchingNames.value.slice(0, SHOWN_LIMIT))

const importPresets = async (event: Event) => {
  const input = event.target as HTMLInputElement
  const { importedNames, skippedCount } = await milkdropPresetStore.importFiles(input.files ?? [])

  input.value = ''

  if (importedNames.length) {
    toastSuccess(t('ui.visualizer.imported', { count: importedNames.length, item: pluralize(importedNames, 'preset') }))
  }

  if (skippedCount) {
    toastWarning(t('ui.visualizer.skipped', { count: skippedCount, item: pluralize(skippedCount, 'file') }))
  }
}

const close = () => emit('close')
</script>
