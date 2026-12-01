<template>
  <section
    v-if="!isEmbedded && !isFolded"
    data-testid="encyclopedia-panel"
    :aria-busy="busy ? 'true' : 'false'"
    :aria-labelledby="titleId"
  >
    <h3 :id="titleId" :class="{ 'sr-only': mode === 'full' }" class="text-3xl font-thin gap-3 mb-8">
      {{ t('encyclopedia.title') }}
    </h3>

    <div v-if="ownDescription">
      <ExpandablePanelText v-if="mode === 'aside'" :text="ownDescription" />
      <p v-else class="whitespace-pre-line">{{ ownDescription }}</p>
    </div>

    <p v-if="hasError" class="mt-4 text-k-danger" role="alert">{{ t('encyclopedia.error') }}</p>

    <p v-if="showNoResults" class="mt-4 text-k-fg-70" role="status">{{ t(noResultsKey) }}</p>

    <template v-if="loadState === 'loading'">
      <ParagraphSkeleton class="mt-4" aria-hidden="true" />
      <p class="mt-3 text-k-fg-70" role="status" aria-live="polite">{{ t('encyclopedia.loading') }}</p>
    </template>

    <template v-if="entry">
      <div class="mt-4">
        <ExpandablePanelText v-if="mode === 'aside'" :text="entry.text" />
        <p v-else class="whitespace-pre-line">{{ entry.text }}</p>
      </div>

      <p class="mt-4 text-[0.95rem]">
        <a :href="entry.source_url" class="text-k-highlight" rel="noopener noreferrer" target="_blank">
          {{ t('encyclopedia.source') }}: {{ entry.source_name }}
          <span class="sr-only">({{ t('encyclopedia.newTab') }})</span>
        </a>
        <ExternalMark />
      </p>

      <section v-if="albumEntity && albumTracks.length" class="mt-6" :aria-label="t('encyclopedia.tracks')">
        <AlbumTrackList :album="albumEntity" :tracks="albumTracks" />
      </section>
    </template>

    <div v-if="primaryMode" ref="primaryAction" class="mt-4 flex gap-2">
      <Btn :disabled="busy" @click="runPrimaryAction">{{ primaryLabel }}</Btn>
    </div>

    <div v-if="showClearAction" class="mt-4">
      <Btn :disabled="clearing" variant="destructive" @click="clearData">{{ t('encyclopedia.clear') }}</Btn>
    </div>
  </section>
</template>

<script lang="ts" setup>
import { computed, nextTick, ref, toRefs, useId, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useDialogBox } from '@/composables/useDialogBox'
import { useMessageToaster } from '@/composables/useMessageToaster'
import { useRouter } from '@/composables/useRouter'

import AlbumTrackList from '@/components/album/AlbumTrackList.vue'
import Btn from '@/components/ui/form/Btn.vue'
import ExternalMark from '@/components/ui/ExternalMark.vue'
import ParagraphSkeleton from '@/components/ui/ParagraphSkeleton.vue'
import ExpandablePanelText from './ExpandablePanelText.vue'
import { encyclopediaPanelService } from '../services/encyclopediaPanelService'
import type { EncyclopediaPanelKind, EncyclopediaPanelPayload } from '../types'

const props = withDefaults(
  defineProps<{ entity: Artist | Album; kind: EncyclopediaPanelKind; mode?: EncyclopediaDisplayMode }>(),
  { mode: 'aside' },
)

const { mode } = toRefs(props)

const emit = defineEmits<{ (e: 'empty'): void }>()

const { t } = useI18n()
const { showConfirmDialog } = useDialogBox()
const { toastError, toastSuccess } = useMessageToaster()
const { getCurrentRoute } = useRouter()

const titleId = `encyclopedia-panel-title-${useId()}`

const payload = ref<EncyclopediaPanelPayload | null>(null)
const hydrating = ref(false)
const hydrateFailed = ref(false)
const loadState = ref<'idle' | 'loading' | 'error'>('idle')
const clearing = ref(false)
const primaryAction = ref<HTMLElement>()

let hydrationToken = 0
let loadToken = 0

const isEmbedded = computed(() => getCurrentRoute()?.meta?.layout === 'embed')

const entry = computed(() => payload.value?.entry ?? null)
const ownDescription = computed(() => props.entity.description || payload.value?.own_description || '')
const canLoad = computed(() =>
  Boolean(payload.value && payload.value.eligible && payload.value.provider_configured && payload.value.can_manage),
)
const busy = computed(() => hydrating.value || loadState.value === 'loading' || clearing.value)

const isFolded = computed(
  () =>
    Boolean(payload.value) &&
    !hydrating.value &&
    !hydrateFailed.value &&
    !ownDescription.value &&
    !entry.value &&
    !canLoad.value,
)

const hasError = computed(() => (hydrateFailed.value && !hydrating.value) || loadState.value === 'error')
const showNoResults = computed(
  () => !entry.value && !hasError.value && loadState.value !== 'loading' && payload.value?.status === 'no_results',
)

const noResultsKey = computed(() => `encyclopedia.noResults.${props.kind}`)

const albumEntity = computed<Album | null>(() => ('artist_id' in props.entity ? props.entity : null))
const albumTracks = computed<AlbumTrack[]>(() =>
  (entry.value?.tracks ?? []).map(track => ({ title: track.title, length: track.duration })),
)

type PrimaryMode = 'load' | 'retry'

const primaryMode = computed<PrimaryMode | null>(() => {
  if (hydrateFailed.value || loadState.value === 'error') {
    return 'retry'
  }

  if (payload.value?.status === 'no_results' && canLoad.value) {
    return 'retry'
  }

  if (payload.value && !payload.value.entry && canLoad.value) {
    return 'load'
  }

  return null
})

const primaryLabel = computed(() => (primaryMode.value === 'retry' ? t('encyclopedia.retry') : t('encyclopedia.load')))
const showClearAction = computed(() => Boolean(entry.value) && Boolean(payload.value?.can_manage))

const focusPrimaryAction = async () => {
  await nextTick()
  primaryAction.value?.querySelector<HTMLButtonElement>('button')?.focus()
}

const hydrate = async (focusOnFailure = false) => {
  const token = ++hydrationToken
  hydrating.value = true

  try {
    const result = await encyclopediaPanelService.fetchFor(props.entity)

    if (token !== hydrationToken) {
      return
    }

    payload.value = result
    hydrateFailed.value = false
  } catch {
    if (token !== hydrationToken) {
      return
    }

    hydrateFailed.value = true
  } finally {
    if (token === hydrationToken) {
      hydrating.value = false

      if (focusOnFailure && hydrateFailed.value) {
        await focusPrimaryAction()
      }
    }
  }
}

const loadEntry = async () => {
  if (!canLoad.value || loadState.value === 'loading') {
    return
  }

  const token = ++loadToken
  loadState.value = 'loading'

  try {
    const result = await encyclopediaPanelService.load(props.entity)

    if (token !== loadToken) {
      return
    }

    payload.value = result
    loadState.value = 'idle'

    if (result.entry) {
      toastSuccess(t('encyclopedia.loaded'))
    } else {
      await focusPrimaryAction()
    }
  } catch {
    if (token !== loadToken) {
      return
    }

    loadState.value = 'error'
    await focusPrimaryAction()
  }
}

const runPrimaryAction = async () => {
  if (busy.value) {
    return
  }

  if (primaryMode.value === 'retry' && hydrateFailed.value) {
    await hydrate(true)
    return
  }

  await loadEntry()
}

const clearData = async () => {
  if (clearing.value || !entry.value) {
    return
  }

  const confirmed = await showConfirmDialog(t('encyclopedia.confirm.body'), t('encyclopedia.confirm.title'))

  if (!confirmed) {
    return
  }

  clearing.value = true

  try {
    await encyclopediaPanelService.clear(props.entity)

    if (payload.value) {
      payload.value = { ...payload.value, entry: null, status: 'ok' }
    }

    toastSuccess(t('encyclopedia.cleared'))
    await hydrate()
  } catch {
    toastError(t('encyclopedia.error'))
  } finally {
    clearing.value = false
  }
}

watch(
  () => props.entity.id,
  () => {
    payload.value = null
    hydrateFailed.value = false
    loadState.value = 'idle'
    loadToken++
    void hydrate()
  },
  { immediate: true },
)

watch([payload, ownDescription, hydrating, loadState], () => {
  if (hydrating.value || hydrateFailed.value || loadState.value === 'loading' || !payload.value) {
    return
  }

  if (!ownDescription.value && !entry.value && !canLoad.value) {
    emit('empty')
  }
})
</script>
