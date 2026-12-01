<template>
  <label class="flex items-start gap-2" :class="disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'">
    <CheckBox v-model="enabled" :disabled="disabled" :name="name ?? preference" class="shrink-0" />
    <span class="flex flex-col">
      <span>{{ label }}</span>
      <span v-if="help" class="text-xs text-k-fg-50">{{ help }}</span>
    </span>
  </label>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { preferenceStore as preferences } from '@/stores/preferenceStore'

import CheckBox from '@/components/ui/form/CheckBox.vue'

const props = defineProps<{
  preference: keyof UserPreferences
  label: string
  name?: string
  disabled?: boolean
  help?: string
}>()

const enabled = computed({
  get: () => preferences[props.preference],
  set: value => (preferences[props.preference] = value),
})
</script>
