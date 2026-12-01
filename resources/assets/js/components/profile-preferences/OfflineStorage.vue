<template>
  <div class="space-y-6">
    <section v-if="!supported" class="text-k-fg-70">{{ t('ui.tooltips.offlineNotSupportedBrowser') }}</section>

    <template v-else>
      <SettingGroup>
        <template #title>{{ t('ui.tooltips.storageUsage') }}</template>
        <div class="space-y-2">
          <div class="flex items-center gap-4">
            <UsageMeter
              :limit="storageQuota"
              :used="storageUsage"
              :aria-label="t('offline.storageUsed')"
              class="flex-1"
            />
            <span class="text-sm text-k-fg-70 whitespace-nowrap">{{ usageLabel }}</span>
          </div>
          <p class="text-sm text-k-fg-70">{{ availableOfflineLabel }}</p>
        </div>
      </SettingGroup>

      <section v-if="cachedSongCount" class="space-y-3">
        <Btn variant="destructive" @click.prevent="clearAll">{{ t('offline.clearAll') }}</Btn>
      </section>
    </template>
  </div>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useOfflinePlayback } from '@/composables/useOfflinePlayback'
import { useDialogBox } from '@/composables/useDialogBox'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { formatBytes } from '@/utils/formatters'

import Btn from '@/components/ui/form/Btn.vue'
import UsageMeter from '@/components/ui/UsageMeter.vue'
import SettingGroup from '@/components/screens/settings/SettingGroup.vue'

const { swReady, storageUsage, storageQuota, cachedSongCount, clearAllOfflineCache } = useOfflinePlayback()

const { showConfirmDialog } = useDialogBox()
const { toastSuccess } = useMessageToaster()
const { t } = useI18n()

const supported = computed(() => swReady.value)

const usageLabel = computed(() => {
  if (!storageQuota.value) return formatBytes(storageUsage.value)
  return `${formatBytes(storageUsage.value)} / ${formatBytes(storageQuota.value)}`
})

const availableOfflineLabel = computed(() => {
  if (cachedSongCount.value === 1) {
    const translated = t('offline.oneSongAvailableOffline')

    return translated === 'offline.oneSongAvailableOffline'
      ? `1 ${t('messages.songSingular').toLowerCase()} ${t('sidebar.availableOffline').toLowerCase()}`
      : translated
  }

  const translated = t('offline.nSongsAvailableOffline', { n: cachedSongCount.value })

  return translated === 'offline.nSongsAvailableOffline'
    ? `${cachedSongCount.value} ${t('messages.songPlural').toLowerCase()} ${t('sidebar.availableOffline').toLowerCase()}`
    : translated
})

const clearAll = async () => {
  if (await showConfirmDialog(t('offline.removeAllConfirm'))) {
    await clearAllOfflineCache()
    toastSuccess(t('offline.allRemoved'))
  }
}
</script>
