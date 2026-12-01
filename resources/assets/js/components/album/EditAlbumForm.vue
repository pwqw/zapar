<template>
  <form name="edit-album" class="md:w-[560px]" @submit.prevent="handleSubmit" @keydown.esc="maybeClose">
    <header>
      <h1>{{ t('albums.edit') }}</h1>
    </header>

    <main class="flex flex-col">
      <AlbumOrArtistEditTabs v-model:description="data.description">
        <FormRow>
          <template #label>{{ t('albums.name') }}</template>
          <TextInput v-model="data.name" v-koel-focus name="name" :placeholder="t('albums.albumName')" required />
        </FormRow>
        <div class="grid grid-cols-2 gap-2">
          <FormRow>
            <template #label>{{ t('albums.artist') }}</template>
            <TextInput v-model="album.artist_name" name="artist" disabled />
          </FormRow>
          <FormRow>
            <template #label>{{ t('albums.releaseYear') }}</template>
            <TextInput v-model="data.year" type="number" name="year" min="1000" />
          </FormRow>
        </div>
        <ArtworkField v-model="data.cover">{{ t('albums.pickOrPasteCover') }}</ArtworkField>
      </AlbumOrArtistEditTabs>
    </main>

    <footer>
      <Btn :disabled="loading" type="submit">{{ t('albums.save') }}</Btn>
      <Btn variant="neutral" @click.prevent="maybeClose">{{ t('albums.cancel') }}</Btn>
    </footer>
  </form>
</template>

<script setup lang="ts">
import { pick } from 'lodash-es'
import { useI18n } from 'vue-i18n'

import type { AlbumUpdateData } from '@/stores/albumStore'
import { albumStore } from '@/stores/albumStore'
import { useAlbumOrArtistEditForm } from '@/composables/useAlbumOrArtistEditForm'
import { encyclopediaService } from '@/services/encyclopediaService'
import { eventBus } from '@/utils/eventBus'

import FormRow from '@/components/ui/form/FormRow.vue'
import Btn from '@/components/ui/form/Btn.vue'
import TextInput from '@/components/ui/form/TextInput.vue'
import ArtworkField from '@/components/ui/form/ArtworkField.vue'
import AlbumOrArtistEditTabs from '@/components/ui/album-artist/AlbumOrArtistEditTabs.vue'

const props = defineProps<{ album: Album }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const { t } = useI18n()

const { album } = props

const close = () => emit('close')

const { data, loading, handleSubmit, maybeClose } = useAlbumOrArtistEditForm<AlbumUpdateData>({
  initialValues: { ...pick(album, 'name', 'year', 'cover'), description: album.description ?? '' },
  artworkField: 'cover',
  fetchOnlineDescription: async () => (await encyclopediaService.fetchForAlbum(album))?.wiki?.full ?? '',
  onSubmit: async data => await albumStore.update(album, data),
  mergeConfirmation: t('albums.mergeConfirmation'),
  onMerge: async data => {
    eventBus.emit('ALBUM_MERGED', album, await albumStore.update(album, { ...data, merge: true }))
  },
  successMessage: t('albums.updated'),
  onSuccess: close,
  onClose: close,
})
</script>
