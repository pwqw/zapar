<template>
  <MenuItem v-if="canShare">
    {{ t('playlists.share') }}
    <template #subMenuItems>
      <MenuItem v-if="canBeShared" @click="copyUrl">
        <template #icon>
          <Icon :icon="faLink" fixed-width />
        </template>
        {{ t('menu.playable.copyUrl') }}
      </MenuItem>
      <MenuItem v-if="allowEmbedding" @click="showEmbedModal">
        <template #icon>
          <Icon :icon="faCode" fixed-width />
        </template>
        {{ t('playlists.embed') }}
      </MenuItem>
    </template>
  </MenuItem>
</template>

<script lang="ts" setup>
import { faCode, faLink } from '@fortawesome/free-solid-svg-icons'
import { computed } from 'vue'
import { Filter } from '@/config/hooks'
import { applyFilters } from '@/hooks'
import { copyText, defineAsyncComponent } from '@/utils/helpers'
import { isEpisode, isSong } from '@/utils/typeGuards'
import { commonStore } from '@/stores/commonStore'
import { playableStore } from '@/stores/playableStore'
import { useContextMenu } from '@/composables/useContextMenu'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { useModal } from '@/composables/useModal'
import { usePolicies } from '@/composables/usePolicies'
import { useI18n } from 'vue-i18n'

const props = defineProps<{ playables: Playable[] }>()

const CreateEmbedForm = defineAsyncComponent(() => import('@/components/embed/CreateEmbedForm.vue'))

const { MenuItem, trigger } = useContextMenu()
const { toastSuccess } = useMessageToaster()
const { t } = useI18n()
const { openModal } = useModal()
const { currentUserCan } = usePolicies()

const playable = computed(() => props.playables[0])
const canBeShared = computed(() =>
  applyFilters<boolean>(
    Filter.PLAYABLE_CAN_BE_SHARED,
    isEpisode(playable.value) || (isSong(playable.value) && playable.value.is_public),
    playable.value,
  ),
)
const shareUrl = computed(() =>
  applyFilters<string>(Filter.SHAREABLE_URL, playableStore.getShareableUrl(playable.value), playable.value),
)
const allowEmbedding = computed(() => commonStore.state.allows_embedding && currentUserCan.createEmbeds())
const canShare = computed(() => props.playables.length === 1 && (canBeShared.value || allowEmbedding.value))

const copyUrl = () =>
  trigger(async () => {
    await copyText(shareUrl.value)
    toastSuccess(t('menu.playable.urlCopied'))
  })

const showEmbedModal = () =>
  trigger(() => openModal<'CREATE_EMBED_FORM'>(CreateEmbedForm, { embeddable: playable.value }))
</script>
