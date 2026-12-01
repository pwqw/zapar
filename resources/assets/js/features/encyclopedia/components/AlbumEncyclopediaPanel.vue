<template>
  <EncyclopediaPanel kind="album" :entity="album" :mode @empty="emit('empty')" />
</template>

<script lang="ts" setup>
import { toRefs } from 'vue'

import EncyclopediaPanel from './EncyclopediaPanel.vue'

const props = withDefaults(defineProps<{ album: Album; mode?: EncyclopediaDisplayMode }>(), { mode: 'aside' })

const { album, mode } = toRefs(props)
const emit = defineEmits<{ (e: 'empty'): void }>()
</script>
