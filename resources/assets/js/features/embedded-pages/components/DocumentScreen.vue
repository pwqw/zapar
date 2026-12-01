<template>
  <div class="flex h-screen w-full flex-col bg-k-bg text-k-fg">
    <header class="flex flex-wrap items-center gap-3 border-b border-k-fg-10 px-4 py-3 sm:px-6">
      <Btn variant="ghost" @click="goBack">
        <span class="inline-flex items-center gap-2">
          <ArrowLeftIcon class="h-4 w-4" />
          {{ t('embeddedPages.back') }}
        </span>
      </Btn>

      <h1 class="min-w-0 flex-1 truncate text-base font-semibold sm:text-lg">{{ heading }}</h1>

      <Btn
        v-if="status === 'ready' && embedUrl"
        tag="a"
        variant="ghost"
        :href="embedUrl"
        target="_blank"
        rel="noopener noreferrer"
      >
        <span class="inline-flex items-center gap-2">
          <ExternalLinkIcon class="h-4 w-4" />
          {{ t('embeddedPages.openInNewTab') }}
        </span>
      </Btn>

      <HookSlot
        v-if="page"
        name="resource.detail.actions"
        :context="{ resource: { id: slug, title: heading }, resourceType: 'document' }"
      />
    </header>

    <div
      v-if="status === 'loading'"
      role="status"
      aria-live="polite"
      class="flex flex-1 flex-col items-center justify-center gap-3 text-k-fg-70"
    >
      <span class="document-spinner" aria-hidden="true" />
      <p>{{ t('embeddedPages.loading') }}</p>
    </div>

    <div v-else-if="status === 'ready' && embedUrl" class="relative flex-1">
      <iframe
        :src="embedUrl"
        :title="pageTitle"
        allow="fullscreen"
        allowfullscreen
        class="h-full w-full border-0"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-forms"
        @error="onFrameError"
        @load="onFrameLoad"
      />

      <div
        v-if="!frameLoaded"
        role="status"
        aria-live="polite"
        class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-k-bg text-k-fg-70"
      >
        <span class="document-spinner" aria-hidden="true" />
        <p>{{ t('embeddedPages.loading') }}</p>
      </div>
    </div>

    <div v-else class="flex flex-1 items-center justify-center overflow-y-auto p-4 sm:p-8">
      <AlertBox v-if="status === 'notFound'" role="alert" type="warning" class="w-full max-w-xl">
        <div class="flex flex-col items-start gap-4">
          <div class="flex flex-col gap-1">
            <p class="font-semibold">{{ t('embeddedPages.notFound') }}</p>
            <p class="text-sm text-k-fg-70">{{ t('embeddedPages.notFoundHint') }}</p>
          </div>

          <Btn variant="neutral" @click="goBack">{{ t('embeddedPages.back') }}</Btn>
        </div>
      </AlertBox>

      <AlertBox v-else-if="status === 'missingUrl'" role="alert" type="warning" class="w-full max-w-xl">
        <div class="flex flex-col items-start gap-4">
          <p>{{ t('embeddedPages.missingUrl') }}</p>

          <div class="flex flex-wrap items-center gap-3">
            <Btn variant="neutral" @click="goBack">{{ t('embeddedPages.back') }}</Btn>

            <Btn
              v-if="backUrl"
              tag="a"
              variant="ghost"
              :aria-label="`${t('embeddedPages.openInNewTab')}: ${backUrl}`"
              :href="backUrl"
              rel="noopener noreferrer"
              target="_blank"
            >
              <span class="inline-flex items-center gap-2">
                <ExternalLinkIcon class="h-4 w-4" />
                {{ t('embeddedPages.openInNewTab') }}
              </span>
            </Btn>

            <span v-if="backUrl" class="break-all text-sm text-k-fg-70">{{ backUrl }}</span>
          </div>
        </div>
      </AlertBox>

      <AlertBox v-else-if="status === 'error'" role="alert" type="danger" class="w-full max-w-xl">
        <div class="flex flex-col items-start gap-4">
          <p>{{ t('embeddedPages.loadError') }}</p>

          <div class="flex flex-wrap items-center gap-3">
            <Btn variant="neutral" @click="retry">{{ t('embeddedPages.retry') }}</Btn>

            <Btn v-if="embedUrl" tag="a" variant="ghost" :href="embedUrl" target="_blank" rel="noopener noreferrer">
              <span class="inline-flex items-center gap-2">
                <ExternalLinkIcon class="h-4 w-4" />
                {{ t('embeddedPages.openInNewTab') }}
              </span>
            </Btn>
          </div>
        </div>
      </AlertBox>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ArrowLeftIcon, ExternalLinkIcon } from 'lucide-vue-next'

import { usePageTitle } from '@/composables/usePageTitle'
import { useRouter } from '@/composables/useRouter'
import { isHttpError } from '@/services/http'

import HookSlot from '@/components/utils/HookSlot.vue'
import AlertBox from '@/components/ui/AlertBox.vue'
import Btn from '@/components/ui/form/Btn.vue'

import { embeddedPageService } from '@/features/embedded-pages/services/embeddedPagesService'
import type { EmbeddedPage } from '@/features/embedded-pages/services/embeddedPagesService'

type Status = 'loading' | 'notFound' | 'missingUrl' | 'error' | 'ready'

const FRAME_LOAD_TIMEOUT_MS = 8_000

const { t } = useI18n()
const { getRouteParam, go, onScreenActivated } = useRouter()

const page = ref<EmbeddedPage | null>(null)
const status = ref<Status>('loading')
const frameLoaded = ref(false)
const slug = ref(getRouteParam('slug') ?? '')

let frameTimeout: ReturnType<typeof setTimeout> | undefined

const httpUrl = (value: string | null | undefined) => {
  if (!value) {
    return null
  }

  try {
    const url = new URL(value)

    return url.protocol === 'http:' || url.protocol === 'https:' ? value : null
  } catch {
    return null
  }
}

const embedUrl = computed(() => httpUrl(page.value?.embed_url))
const backUrl = computed(() => httpUrl(page.value?.back_url))
const pageTitle = computed(() => page.value?.title ?? t('embeddedPages.loading'))

const heading = computed(() => {
  if (page.value?.title) {
    return page.value.title
  }

  if (status.value === 'notFound') {
    return t('embeddedPages.notFound')
  }

  if (status.value === 'error') {
    return t('embeddedPages.loadError')
  }

  return t('embeddedPages.loading')
})

const clearFrameTimeout = () => {
  clearTimeout(frameTimeout)
  frameTimeout = undefined
}

const startFrameTimeout = () => {
  clearFrameTimeout()

  frameTimeout = setTimeout(() => {
    if (!frameLoaded.value) {
      status.value = 'error'
    }
  }, FRAME_LOAD_TIMEOUT_MS)
}

const loadPage = async (forSlug: string) => {
  clearFrameTimeout()

  status.value = 'loading'
  frameLoaded.value = false
  page.value = null

  try {
    const fetchedPage = await embeddedPageService.getPage(forSlug)

    page.value = fetchedPage

    if (httpUrl(fetchedPage.embed_url)) {
      status.value = 'ready'
      startFrameTimeout()
    } else {
      status.value = 'missingUrl'
    }
  } catch (error: unknown) {
    status.value = isHttpError(error) && error.response.status === 404 ? 'notFound' : 'error'
  }
}

const retry = () => {
  if (slug.value) {
    void loadPage(slug.value)
  }
}

const goBack = () => {
  if (window.history.length > 1) {
    go(-1)
    return
  }

  if (backUrl.value) {
    window.location.assign(backUrl.value)
    return
  }

  go('/home')
}

const onFrameLoad = () => {
  frameLoaded.value = true
  clearFrameTimeout()
}

const onFrameError = () => {
  clearFrameTimeout()
  status.value = 'error'
}

watch(
  slug,
  value => {
    if (value) {
      void loadPage(value)
    }
  },
  { immediate: true },
)

onScreenActivated('document', () => (slug.value = getRouteParam('slug') ?? ''))

usePageTitle().useScreenTitle('document', () => page.value?.title)

onBeforeUnmount(clearFrameTimeout)
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';

.document-spinner {
  @apply h-8 w-8 animate-spin rounded-full border-2 border-k-fg-20 border-t-k-highlight;
}
</style>
