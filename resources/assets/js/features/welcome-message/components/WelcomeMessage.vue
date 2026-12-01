<template>
  <div
    v-if="renderedBody"
    :aria-label="t('settings.welcomeMessage')"
    class="rich-text w-full max-w-[288px] rounded-xl border border-k-fg-10 bg-k-fg-3 px-5 py-4 text-sm leading-6 text-k-fg-80"
    data-testid="welcome-message"
    role="note"
    v-html="renderedBody"
  />
</template>

<script lang="ts" setup>
import { computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useWelcomeMessage } from '@/features/welcome-message/composables/useWelcomeMessage'
import { renderWelcomeMessage } from '@/features/welcome-message/utils/renderWelcomeMessage'

const { t } = useI18n()
const { body, variables, load } = useWelcomeMessage()

const renderedBody = computed(() => renderWelcomeMessage(body.value, variables.value))

onMounted(load)
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';

.rich-text :deep(a) {
  @apply underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-k-highlight;
}
</style>
