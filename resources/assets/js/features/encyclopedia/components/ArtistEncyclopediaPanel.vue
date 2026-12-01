<template>
  <EncyclopediaPanel kind="artist" :entity="artist" :mode @empty="emit('empty')" />
</template>

<script lang="ts" setup>
import { toRefs } from 'vue'

import EncyclopediaPanel from './EncyclopediaPanel.vue'

const props = withDefaults(defineProps<{ artist: Artist; mode?: EncyclopediaDisplayMode }>(), { mode: 'aside' })

const { artist, mode } = toRefs(props)
const emit = defineEmits<{ (e: 'empty'): void }>()
</script>
