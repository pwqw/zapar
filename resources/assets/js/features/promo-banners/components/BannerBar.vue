<template>
  <div
    class="bg-k-bg text-[0.9rem] px-6 py-4 flex z-10 space-x-3 flex-wrap items-center"
    role="region"
    :aria-label="banner.title"
  >
    <p class="min-w-0 flex-1 whitespace-pre-line break-words line-clamp-3 text-k-fg">
      {{ banner.body || banner.title }}
    </p>

    <a
      v-if="banner.link_url"
      :href="banner.link_url"
      :rel="isExternal ? 'noopener noreferrer' : undefined"
      :target="isExternal ? '_blank' : undefined"
      class="min-w-0 break-words underline"
    >
      {{ banner.link_label ?? t('promoBanners.openLink') }}
    </a>

    <button
      v-if="banner.dismissible"
      class="shrink-0 text-k-fg-70 hover:text-k-fg"
      type="button"
      @click="emit('dismiss')"
    >
      <XIcon class="w-4 h-4" />
      <span class="sr-only">{{ t('promoBanners.close') }}</span>
    </button>
  </div>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { XIcon } from 'lucide-vue-next'

const props = defineProps<{
  banner: {
    title: string
    body: string
    link_url?: string | null
    link_label?: string | null
    dismissible?: boolean
  }
}>()

const emit = defineEmits<{ (e: 'dismiss'): void }>()

const { t } = useI18n()

const isExternal = computed(() => /^https?:\/\//i.test(props.banner.link_url ?? ''))
</script>
