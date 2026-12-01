<template>
  <slot />
</template>

<script lang="ts" setup>
import { WifiOffIcon } from 'lucide-vue-next'
import { onBeforeUnmount, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useMessageToaster } from '@/composables/useMessageToaster'

const { t } = useI18n()

let dismissToast: ReturnType<typeof useMessageToaster>['dismissToast']
let toastId: string

onMounted(() => {
  const toaster = useMessageToaster()
  dismissToast = toaster.dismissToast
  toastId = toaster.toastWarning({ content: t('notifications.offline'), icon: WifiOffIcon, persistent: true })
})

onBeforeUnmount(() => dismissToast(toastId))
</script>
