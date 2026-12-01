<template>
  <article class="flex min-w-0 flex-col gap-3">
    <img
      v-if="imageSrc"
      :alt="props.banner.title"
      :src="imageSrc"
      class="max-h-48 w-full rounded-md bg-k-fg-5 object-contain"
    />

    <component :is="headingTag" :id="labelledBy" class="break-words text-lg font-semibold text-k-fg">
      {{ props.banner.title }}
    </component>

    <p class="whitespace-pre-line break-words text-k-fg-70">{{ props.banner.body }}</p>

    <a
      v-if="props.banner.link_url"
      :href="props.banner.link_url"
      :rel="isExternal ? 'noopener noreferrer' : undefined"
      :target="isExternal ? '_blank' : undefined"
      class="break-all text-sm underline"
    >
      {{ props.banner.link_label ?? t('promoBanners.openLink') }}
    </a>

    <img
      v-if="qrSrc"
      :alt="t('promoBanners.qrAlt', { title: props.banner.title })"
      :src="qrSrc"
      class="size-32 rounded bg-white p-2"
    />
  </article>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { QrMode } from '@/features/promo-banners/types'
import { useBannerQrCode } from '@/features/promo-banners/composables/useBannerQrCode'

const props = withDefaults(
  defineProps<{
    banner: {
      title: string
      body: string
      link_url?: string | null
      link_label?: string | null
      image?: string | null
      image_url?: string | null
      qr_mode: QrMode
      qr_image?: string | null
      qr_image_url?: string | null
    }
    headingLevel?: 2 | 3 | 4
    labelledBy?: string
  }>(),
  { headingLevel: 3 },
)

const { t } = useI18n()

const headingTag = computed(() => `h${props.headingLevel}`)

const isExternal = computed(() => /^https?:\/\//i.test(props.banner.link_url ?? ''))

const imageSrc = computed(() =>
  props.banner.image?.startsWith('data:') ? props.banner.image : (props.banner.image_url ?? null),
)

const isGeneratedQr = computed(() => props.banner.qr_mode === 'generated')

const { dataUrl: generatedQr } = useBannerQrCode(computed(() => (isGeneratedQr.value ? props.banner.link_url : null)))

const qrSrc = computed(() => {
  if (isGeneratedQr.value) {
    return generatedQr.value
  }

  return props.banner.qr_image?.startsWith('data:') ? props.banner.qr_image : (props.banner.qr_image_url ?? null)
})
</script>
