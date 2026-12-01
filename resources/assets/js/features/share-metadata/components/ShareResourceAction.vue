<template>
  <Btn
    v-if="isVisible"
    variant="ghost"
    :disabled="!canShare"
    :title="canShare ? t('shareMetadata.copy_link') : t('shareMetadata.not_available')"
    @click.prevent="copyLink"
  >
    <Icon :icon="faShareNodes" fixed-width />
    <span class="sr-only">{{ t('shareMetadata.share') }}</span>
  </Btn>
</template>

<script lang="ts" setup>
import { faShareNodes } from '@fortawesome/free-solid-svg-icons'
import { useI18n } from 'vue-i18n'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { copyText } from '@/utils/helpers'
import Btn from '@/components/ui/form/Btn.vue'
import { useResourceShare } from '../composables/useResourceShare'

const props = defineProps<{
  resource: { id: string; is_public?: boolean }
  resourceType: string
}>()

const { t } = useI18n()
const { toastSuccess } = useMessageToaster()
const { isVisible, canShare, shareUrl } = useResourceShare(
  () => props.resource,
  () => props.resourceType,
)

const copyLink = async () => {
  if (!canShare.value) {
    return
  }

  await copyText(shareUrl.value)
  toastSuccess(t('shareMetadata.link_copied'))
}
</script>
