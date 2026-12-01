<template>
  <section v-if="banner" :aria-labelledby="titleId" class="mt-4 flex min-w-0 flex-col">
    <BannerCard :banner="banner" :heading-level="3" :labelled-by="titleId" />
  </section>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { promoBannerStore } from '@/features/promo-banners/stores/promoBannerStore'

import BannerCard from '@/features/promo-banners/components/BannerCard.vue'

defineOptions({ inheritAttrs: false })

const banner = computed(() => promoBannerStore.aboutBanner)

const titleId = computed(() => `promo-banner-title-${banner.value?.id ?? 'none'}`)
</script>
