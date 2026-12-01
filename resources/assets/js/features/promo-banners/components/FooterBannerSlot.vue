<template>
  <BannerBar v-if="banner" :banner="banner" @dismiss="handleDismiss" />
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'

import BannerBar from '@/features/promo-banners/components/BannerBar.vue'

const banner = computed(() => {
  const footerBanner = promoBannerStore.footerBanner

  return footerBanner && !promoBannerStore.isDismissed(footerBanner) ? footerBanner : null
})

const handleDismiss = () => {
  if (banner.value) {
    promoBannerStore.dismiss(banner.value.id)
  }
}
</script>
