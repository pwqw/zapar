<script lang="ts">
import { defineComponent, onBeforeUnmount, onMounted, watch } from 'vue'
import { UiRegion, useUiRegions } from '@/composables/useUiRegions'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'

export default defineComponent({
  name: 'PromoBannerRuntime',

  setup() {
    const { claim } = useUiRegions()

    let releaseFooterBar: (() => void) | null = null

    const syncFooterBarClaim = (hasFooterBanner: boolean) => {
      if (hasFooterBanner && !releaseFooterBar) {
        releaseFooterBar = claim(UiRegion.FOOTER_BAR)
        return
      }

      if (!hasFooterBanner && releaseFooterBar) {
        releaseFooterBar()
        releaseFooterBar = null
      }
    }

    watch(() => Boolean(promoBannerStore.footerBanner), syncFooterBarClaim, { immediate: true })

    onMounted(() => {
      void promoBannerStore.load()
    })

    onBeforeUnmount(() => {
      releaseFooterBar?.()
      releaseFooterBar = null
    })

    return () => null
  },
})
</script>
