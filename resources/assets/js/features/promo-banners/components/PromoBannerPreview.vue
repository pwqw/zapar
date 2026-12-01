<template>
  <section class="flex min-w-0 flex-col gap-4">
    <h4 class="text-sm font-semibold text-k-fg-70">{{ t('promoBanners.preview') }}</h4>

    <div class="flex min-w-0 flex-col gap-2">
      <p class="text-xs uppercase tracking-wide text-k-fg-50">{{ t('promoBanners.placement.about') }}</p>
      <BannerCard :banner="banner" :heading-level="3" />
    </div>

    <div class="flex min-w-0 flex-col gap-2">
      <p class="text-xs uppercase tracking-wide text-k-fg-50">{{ t('promoBanners.placement.footer') }}</p>
      <BannerBar :banner="banner" />
    </div>
  </section>
</template>

<script lang="ts" setup>
import { useI18n } from 'vue-i18n'
import type { Banner } from '@/features/promo-banners/types'

import BannerBar from '@/features/promo-banners/components/BannerBar.vue'
import BannerCard from '@/features/promo-banners/components/BannerCard.vue'

defineProps<{ banner: Banner }>()

const { t } = useI18n()
</script>
