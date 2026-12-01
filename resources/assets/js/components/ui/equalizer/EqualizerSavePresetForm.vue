<template>
  <form class="flex gap-2 items-center w-full" @submit.prevent="handleSubmit" @keydown.esc="maybeClose">
    <TextInput
      v-model="data.name"
      v-koel-focus
      name="preset-name"
      :placeholder="$t('ui.equalizer.presetName')"
      :aria-label="$t('ui.equalizer.presetName')"
      required
    />
    <Btn type="submit" variant="ghost">{{ $t('ui.buttons.save') }}</Btn>
    <Btn type="button" variant="neutral" @click.prevent="maybeClose">{{ $t('dialogs.cancel') }}</Btn>
  </form>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import { useForm } from '@/composables/useForm'

import Btn from '@/components/ui/form/Btn.vue'
import TextInput from '@/components/ui/form/TextInput.vue'

const emit = defineEmits<{
  (e: 'submit', name: string): void
  (e: 'cancel'): void
}>()

const { t } = useI18n()

const { data, handleSubmit, maybeClose } = useForm<{ name: string }>({
  initialValues: { name: '' },
  validator: ({ name }) => name.trim().length > 0,
  onSubmit: async ({ name }) => emit('submit', name.trim()),
  onClose: () => emit('cancel'),
  discardConfirmation: t('ui.equalizer.discardPresetName'),
})
</script>
