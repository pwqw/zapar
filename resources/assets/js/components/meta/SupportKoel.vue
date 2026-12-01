<template>
  <HookSlot v-if="isClaimed(UiRegion.FOOTER_BAR)" name="footer.bar" />
  <div
    v-else-if="shown && isVisible(UiSurface.PLUS_SPONSORSHIP_BAR)"
    class="bg-k-bg text-[0.9rem] px-6 py-4 flex z-10 space-x-3"
    data-testid="support-bar"
  >
    <i18n-t keypath="content.support.description" class="flex-1" scope="global" tag="p">
      <template #github>
        <a href="https://github.com/users/phanan/sponsorship" rel="noopener" target="_blank">{{
          $t('meta.gitHubSponsors')
        }}</a>
      </template>
      <template #opencollective>
        <a href="https://opencollective.com/koel" rel="noopener" target="_blank">{{ $t('meta.openCollective') }}</a>
      </template>
    </i18n-t>
    <button type="button" @click.prevent="close">{{ $t('content.support.hide') }}</button>
    <span class="block after:content-['•'] after:block" />
    <button type="button" @click.prevent="stopBugging">{{ $t('content.support.dontBugAgain') }}</button>
  </div>
</template>

<script lang="ts" setup>
import isMobile from 'ismobilejs'
import { ref, watch } from 'vue'
import { preferenceStore } from '@/stores/preferenceStore'
import { useKoelPlus } from '@/composables/useKoelPlus'
import { useUiSurfaces } from '@/composables/useUiSurfaces'
import { UiRegion, useUiRegions } from '@/composables/useUiRegions'
import { UiSurface } from '@/config/uiSurfaces'
import HookSlot from '@/components/utils/HookSlot.vue'

const delayUntilShow = 30 * 60 * 1000 // 30 minutes

const shown = ref(false)

const { isPlus } = useKoelPlus()
const { isVisible } = useUiSurfaces()
const { isClaimed } = useUiRegions()

const setUpShowBarTimeout = () => setTimeout(() => (shown.value = true), delayUntilShow)
const close = () => (shown.value = false)

const stopBugging = () => {
  preferenceStore.set('support_bar_no_bugging', true)
  close()
}

watch(
  preferenceStore.initialized,
  initialized => {
    if (!initialized) {
      return
    }

    if (preferenceStore.state.support_bar_no_bugging || isMobile.any) {
      return
    }

    if (isPlus.value) {
      return
    }

    if (isClaimed(UiRegion.FOOTER_BAR) || !isVisible(UiSurface.PLUS_SPONSORSHIP_BAR)) {
      return
    }

    setUpShowBarTimeout()
  },
  { immediate: true },
)
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';
a {
  @apply text-k-fg hover:text-k-highlight;
}

button {
  @apply text-k-fg text-[0.9rem] hover:text-k-highlight;
}
</style>
