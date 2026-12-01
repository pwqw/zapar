<template>
  <form
    name="create-playlist-folder"
    class="md:w-[420px] min-w-full"
    @submit.prevent="handleSubmit"
    @keydown.esc="maybeClose"
  >
    <header>
      <h1>{{ t('playlists.folder.new') }}</h1>
    </header>

    <main>
      <FormRow>
        <TextInput v-model="data.name" v-koel-focus name="name" :placeholder="t('playlists.folder.name')" required />
      </FormRow>
    </main>

    <footer>
      <Btn :disabled="loading" type="submit">{{ t('ui.buttons.save') }}</Btn>
      <Btn variant="neutral" @click.prevent="maybeClose">{{ t('dialogs.cancel') }}</Btn>
    </footer>
  </form>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { playlistFolderStore } from '@/stores/playlistFolderStore'
import { useForm } from '@/composables/useForm'

import Btn from '@/components/ui/form/Btn.vue'
import TextInput from '@/components/ui/form/TextInput.vue'
import FormRow from '@/components/ui/form/FormRow.vue'

const emit = defineEmits<{ (e: 'close'): void }>()
const props = withDefaults(defineProps<{ parent?: PlaylistFolder | null }>(), {
  parent: null,
})

const { t } = useI18n()

const close = () => emit('close')

const { data, loading, handleSubmit, maybeClose } = useForm<Pick<PlaylistFolder, 'name'>>({
  initialValues: {
    name: '',
  },
  toast: {
    loading: t('playlists.folder.creating'),
    success: (folder: PlaylistFolder) => t('playlists.folder.created', { name: folder.name }),
  },
  onSubmit: async ({ name }) =>
    props.parent ? await playlistFolderStore.store(name, props.parent) : await playlistFolderStore.store(name),
  onSuccess: close,
  onClose: close,
})
</script>
