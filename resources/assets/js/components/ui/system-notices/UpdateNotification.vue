<template>
  <slot />
</template>

<script lang="ts" setup>
import { RocketIcon } from 'lucide-vue-next'
import { onBeforeUnmount, onMounted } from 'vue'
import { useEventListener } from '@vueuse/core'
import { useI18n } from 'vue-i18n'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { forceReloadWindow } from '@/utils/helpers'
import { isNewerVersionDeployed } from '@/utils/deployment'
import { eventBus } from '@/utils/eventBus'

let toastInfo: ReturnType<typeof useMessageToaster>['toastInfo']
let shown = false
const { t } = useI18n()

const showNotice = () => {
  if (shown) {
    return
  }

  shown = true

  toastInfo({
    content: t('meta.updated'),
    icon: RocketIcon,
    actions: [{ label: t('misc.reload'), handler: forceReloadWindow, primary: true }],
    onDismiss: () => (shown = false),
  })
}

onMounted(() => {
  toastInfo = useMessageToaster().toastInfo
  eventBus.on('NEW_VERSION_DEPLOYED', showNotice)
})

onBeforeUnmount(() => eventBus.off('NEW_VERSION_DEPLOYED', showNotice))

useEventListener(window, 'vite:preloadError', async () => {
  if (await isNewerVersionDeployed()) {
    showNotice()
  }
})
</script>
