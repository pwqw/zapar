<template>
  <Btn
    v-if="isVisible(UiSurface.PLUS_UPGRADE)"
    class="block w-full rounded-md px-4 py-3 text-white/80 hover:text-white bg-linear-to-r to-[#c62be8] from-[#671ce4] text-left!"
    @click.prevent="showPlusModal"
  >
    <Icon :icon="faPlus" fixed-width />
    {{ $t('koelPlus.upgrade') }}
  </Btn>
</template>

<script lang="ts" setup>
import { faPlus } from '@fortawesome/free-solid-svg-icons'
import { defineAsyncComponent } from '@/utils/helpers'
import { useModal } from '@/composables/useModal'
import { useUiSurfaces } from '@/composables/useUiSurfaces'
import { UiSurface } from '@/config/uiSurfaces'

import Btn from '@/components/ui/form/Btn.vue'

const KoelPlusModal = defineAsyncComponent(() => import('@/components/koel-plus/KoelPlusModal.vue'))
const { openModal } = useModal()
const { isVisible } = useUiSurfaces()

const showPlusModal = () => openModal<'KOEL_PLUS'>(KoelPlusModal)
</script>
