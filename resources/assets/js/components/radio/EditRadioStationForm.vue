<template>
  <form
    name="edit-radio-station"
    class="md:w-[420px] min-w-full"
    @submit.prevent="handleSubmit"
    @keydown.esc="maybeClose"
  >
    <header>
      <h1>{{ t('radio.edit') }}</h1>
    </header>

    <main class="flex flex-col gap-5">
      <FormRow>
        <template #label>{{ t('radio.name') }}</template>
        <TextInput v-model="data.name" v-koel-focus name="name" :placeholder="t('radio.namePlaceholder')" required />
      </FormRow>
      <FormRow>
        <template #label>{{ t('radio.url') }}</template>
        <TextInput v-model="data.url" type="url" name="url" :placeholder="t('radio.urlPlaceholder')" required />
      </FormRow>
      <FormRow>
        <template #label>{{ t('radio.homepageUrl') }}</template>
        <TextInput
          v-model="data.homepage_url"
          type="url"
          name="homepage_url"
          :placeholder="t('radio.homepageUrlPlaceholder')"
        />
      </FormRow>
      <FormRow class="description flex-1">
        <template #label>{{ t('radio.description') }}</template>
        <TextArea
          v-model="data.description"
          name="description"
          class="grow shrink-0 h-28"
          :placeholder="t('radio.descriptionPlaceholder')"
        />
      </FormRow>
      <ArtworkField v-model="data.logo">{{ t('radio.pickOrPasteLogo') }}</ArtworkField>
      <FormRow v-if="canPublish">
        <label>
          <CheckBox v-model="data.is_public" name="is_public" />
          <span class="ml-2">{{ t('radio.accessibleToAll') }}</span>
        </label>
      </FormRow>
    </main>

    <footer>
      <Btn :disabled="loading" type="submit">{{ t('radio.save') }}</Btn>
      <Btn variant="neutral" @click.prevent="maybeClose">{{ t('radio.cancel') }}</Btn>
    </footer>
  </form>
</template>

<script setup lang="ts">
import { pick } from 'lodash-es'
import { computed, toRaw } from 'vue'
import { useI18n } from 'vue-i18n'

import type { RadioStationData } from '@/stores/radioStationStore'
import { radioStationStore } from '@/stores/radioStationStore'
import { useAuthorization } from '@/composables/useAuthorization'
import { useForm } from '@/composables/useForm'
import { playback } from '@/services/playbackManager'

import TextInput from '@/components/ui/form/TextInput.vue'
import Btn from '@/components/ui/form/Btn.vue'
import FormRow from '@/components/ui/form/FormRow.vue'
import TextArea from '@/components/ui/form/TextArea.vue'
import CheckBox from '@/components/ui/form/CheckBox.vue'
import ArtworkField from '@/components/ui/form/ArtworkField.vue'

const props = defineProps<{ station: RadioStation }>()
const emit = defineEmits<{ (e: 'close'): void }>()

const { station } = props
const { t } = useI18n()
const { currentUser } = useAuthorization()

const canPublish = computed(() => Boolean(currentUser.value?.verified))

const close = () => emit('close')

const { data, loading, handleSubmit, maybeClose } = useForm<RadioStationData>({
  initialValues: { ...pick(station, 'name', 'url', 'homepage_url', 'description', 'is_public', 'logo') },
  toast: {
    loading: t('radio.saving'),
    success: t('radio.updated'),
  },
  onSubmit: async data => {
    const formData = structuredClone(toRaw(data))

    if (formData.logo === station.logo) {
      delete formData.logo
    }

    const current = radioStationStore.current
    const onAirUrl = current?.id === station.id && current.playback_state === 'Playing' ? station.url : null

    const updated = await radioStationStore.update(station, formData)

    if (onAirUrl && onAirUrl !== updated.url) {
      await playback('radio').play(updated)
    }
  },
  onSuccess: close,
  onClose: close,
})
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';
.description :deep(label) {
  @apply flex-1 flex flex-col;
}
</style>
