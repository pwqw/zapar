<template>
  <slot />
</template>

<script lang="ts" setup>
import { onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthorization } from '@/composables/useAuthorization'
import { useErrorHandler } from '@/composables/useErrorHandler'
import { useOverlay } from '@/composables/useOverlay'
import { commonStore } from '@/stores/commonStore'
import { consentStore } from '@/stores/consentStore'
import { preferenceStore as preferences } from '@/stores/preferenceStore'
import { logger } from '@/utils/logger'
import { shouldWarnUponWindowUnload as shouldWarnAboutOfflineCaching } from '@/composables/useOfflinePlayback'
import { useUpload } from '@/composables/useUpload'

const emits = defineEmits<{
  (e: 'success'): void
  (e: 'error', err: unknown): void
}>()

const { t } = useI18n()
const { showOverlay, hideOverlay } = useOverlay()
const { currentUser } = useAuthorization()
const { handleHttpError } = useErrorHandler()
const { unfinishedUploadCount } = useUpload()

/**
 * Request for notification permission if it's not provided and the user is OK with notifications.
 */
const requestNotificationPermission = async () => {
  if (
    preferences.show_now_playing_notification &&
    window.Notification &&
    window.Notification.permission !== 'granted'
  ) {
    preferences.show_now_playing_notification = (await window.Notification.requestPermission()) === 'denied'
  }
}

onMounted(async () => {
  showOverlay({ message: t('misc.pleaseWait') })

  try {
    await commonStore.init()

    try {
      await consentStore.init()
    } catch (error: unknown) {
      logger.error(error)
    }

    await requestNotificationPermission()

    window.addEventListener('beforeunload', (e: BeforeUnloadEvent) => {
      if (unfinishedUploadCount.value > 0 || shouldWarnAboutOfflineCaching() || preferences.confirm_before_closing) {
        e.preventDefault()
        e.returnValue = ''
      }
    })

    const { broadcastSubscriber } = await import('@/services/broadcastSubscriber')
    broadcastSubscriber.init(currentUser.value.id)

    const { socketService } = await import('@/services/socketService')

    if (await socketService.init()) {
      const { socketListener } = await import('@/services/socketListener')
      socketListener.listen()
    }

    emits('success')
  } catch (error: unknown) {
    handleHttpError(error)
    emits('error', error)
  } finally {
    hideOverlay()
  }
})
</script>
