<template>
  <div>
    <div ref="content" :class="{ 'max-h-[6lh] overflow-hidden': collapsible && !expanded }">
      <p class="whitespace-pre-line">{{ text }}</p>
    </div>

    <Btn
      v-if="collapsible"
      class="mt-2"
      size="small"
      variant="ghost"
      :aria-expanded="expanded"
      @click="expanded = !expanded"
    >
      {{ expanded ? t('encyclopedia.showLess') : t('encyclopedia.showMore') }}
    </Btn>
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useResizeObserver } from '@vueuse/core'
import { useI18n } from 'vue-i18n'

import Btn from '@/components/ui/form/Btn.vue'

const LONG_TEXT_THRESHOLD = 280

const props = defineProps<{ text: string }>()

const { t } = useI18n()

const content = ref<HTMLElement>()
const expanded = ref(false)
const overflowDetected = ref(false)

const isLong = computed(() => props.text.length > LONG_TEXT_THRESHOLD)
const collapsible = computed(() => isLong.value || overflowDetected.value)

const measure = () => {
  if (expanded.value || !content.value) {
    return
  }

  overflowDetected.value = overflowDetected.value || content.value.scrollHeight > content.value.clientHeight + 1
}

useResizeObserver(content, measure)
onMounted(measure)

watch(
  () => props.text,
  () => {
    expanded.value = false
    overflowDetected.value = false
  },
)
</script>
