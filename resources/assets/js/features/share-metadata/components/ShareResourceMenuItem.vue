<template>
  <MenuItem v-if="isVisible && canShare" :title="t('shareMetadata.copy_link')" @click="copyLink">
    <template #icon>
      <Icon :icon="faLink" fixed-width />
    </template>
    {{ t('shareMetadata.copy_link') }}
  </MenuItem>
  <MenuItem
    v-else-if="isVisible"
    aria-disabled="true"
    class="cursor-not-allowed pointer-events-none opacity-50"
    :title="t('shareMetadata.not_available')"
  >
    <template #icon>
      <Icon :icon="faLink" fixed-width />
    </template>
    {{ t('shareMetadata.copy_link') }}
  </MenuItem>
</template>

<script lang="ts" setup>
import { faLink } from '@fortawesome/free-solid-svg-icons'
import { useI18n } from 'vue-i18n'
import { useContextMenu } from '@/composables/useContextMenu'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { copyText } from '@/utils/helpers'
import { useResourceShare } from '../composables/useResourceShare'

const props = defineProps<{
  resource: { id: string; is_public?: boolean }
  resourceType: string
}>()

const { t } = useI18n()
const { MenuItem, trigger } = useContextMenu()
const { toastSuccess } = useMessageToaster()
const { isVisible, canShare, shareUrl } = useResourceShare(
  () => props.resource,
  () => props.resourceType,
)

const copyLink = () =>
  trigger(async () => {
    await copyText(shareUrl.value)
    toastSuccess(t('shareMetadata.link_copied'))
  })
</script>
