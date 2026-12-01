<template>
  <form name="add-podcast" class="md:w-[420px] min-w-full" @submit.prevent="handleSubmit" @keydown.esc="maybeClose">
    <header>
      <h1>{{ t('podcasts.new') }}</h1>
    </header>

    <main>
      <FormRow>
        <template #label>{{ t('podcasts.url') }}</template>
        <TextInput
          v-model="data.url"
          v-koel-focus
          :disabled="loading"
          name="url"
          :placeholder="t('podcasts.feedUrlPlaceholder')"
          required
          type="url"
        />
        <template #help>{{ t('podcasts.feedUrlHelp') }}</template>
      </FormRow>
    </main>

    <footer>
      <Btn :disabled="loading" type="submit">{{ t('podcasts.save') }}</Btn>
      <Btn variant="neutral" :disabled="loading" @click.prevent="maybeClose">{{ t('podcasts.cancel') }}</Btn>
    </footer>
  </form>
</template>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { podcastStore } from '@/stores/podcastStore'
import { useForm } from '@/composables/useForm'

import TextInput from '@/components/ui/form/TextInput.vue'
import Btn from '@/components/ui/form/Btn.vue'
import FormRow from '@/components/ui/form/FormRow.vue'

const emit = defineEmits<{ (e: 'close'): void }>()

const { t } = useI18n()

const close = () => emit('close')

const { loading, handleSubmit, data, maybeClose } = useForm<Pick<Podcast, 'url'>>({
  initialValues: {
    url: '',
  },
  toast: {
    loading: t('podcasts.adding'),
    success: (podcast: Podcast) => t('podcasts.added', { title: podcast.title }),
  },
  onSubmit: async ({ url }) => await podcastStore.store(url),
  onSuccess: close,
  onError: error =>
    useErrorHandler('dialog').handleHttpError(error, {
      409: t('podcasts.alreadySubscribed'),
    }),
  onClose: close,
})
</script>
