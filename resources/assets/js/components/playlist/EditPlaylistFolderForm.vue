<template>
  <form name="edit-playlist-folder" @submit.prevent="handleSubmit" @keydown.esc="maybeClose">
    <header>
      <h1>{{ t('playlists.folder.edit') }}</h1>
    </header>

    <main class="flex flex-col gap-4">
      <FormRow>
        <TextInput
          v-model="data.name"
          v-koel-focus
          :aria-label="t('playlists.folder.name')"
          name="name"
          :placeholder="t('playlists.folder.name')"
          required
        />
      </FormRow>
      <FormRow>
        <template #label>{{ t('playlists.folder.parent') }}</template>
        <SelectBox v-model="data.parent_id">
          <option :value="null">{{ t('playlists.folder.root') }}</option>
          <option v-for="parent in parentFolders" :key="parent.id" :value="parent.id">
            {{ playlistFolderStore.pathFor(parent) }}
          </option>
        </SelectBox>
      </FormRow>
    </main>

    <footer>
      <Btn :disabled="loading" type="submit">{{ t('ui.buttons.save') }}</Btn>
      <Btn variant="neutral" @click.prevent="maybeClose">{{ t('dialogs.cancel') }}</Btn>
    </footer>
  </form>
</template>

<script lang="ts" setup>
import { orderBy, pick } from 'lodash-es'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { playlistFolderStore } from '@/stores/playlistFolderStore'
import { useForm } from '@/composables/useForm'

import Btn from '@/components/ui/form/Btn.vue'
import TextInput from '@/components/ui/form/TextInput.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import SelectBox from '@/components/ui/form/SelectBox.vue'

const props = defineProps<{ folder: PlaylistFolder }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const { folder } = props

const parentFolders = computed(() => {
  const unavailableParentIds = new Set([
    folder.id,
    ...playlistFolderStore.descendantsOf(folder).map(descendant => descendant.id),
  ])

  return orderBy(
    playlistFolderStore.state.folders.filter(candidate => !unavailableParentIds.has(candidate.id)),
    candidate => playlistFolderStore.pathFor(candidate),
  )
})

const { t } = useI18n()

const close = () => emit('close')

const { data, loading, handleSubmit, maybeClose } = useForm<Pick<PlaylistFolder, 'name' | 'parent_id'>>({
  initialValues: pick(folder, 'name', 'parent_id'),
  toast: {
    loading: t('playlists.folder.saving'),
    success: t('playlists.folder.updated'),
  },
  onSubmit: async changes => await playlistFolderStore.update(folder, changes),
  onSuccess: close,
  onClose: close,
})
</script>
