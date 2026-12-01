<template>
  <component :is="panel" v-if="panel" :album="album" :mode="mode" @empty="emit('empty')" />

  <AlbumArtistInfo v-else :mode="mode" data-testid="album-info">
    <template #header>{{ albumStore.isUnknown(album) ? t('screens.unknownAlbum') : album.name }}</template>

    <template #art>
      <AlbumThumbnail :entity="album" class="group" />
    </template>

    <ParagraphSkeleton v-if="loading" role="status" aria-busy="true" :aria-label="$t('ui.loading')" />

    <template v-if="!loading && info?.wiki">
      <div class="rich-text" v-html="info.wiki.full" />

      <TrackList v-if="info.tracks?.length" :album :tracks="info.tracks" class="mt-8" data-testid="album-info-tracks" />
    </template>

    <template v-if="!loading && info?.url" #footer>
      <a :href="info.url" rel="noopener" target="_blank">{{ t('albums.source') }}</a>
    </template>
  </AlbumArtistInfo>
</template>

<script lang="ts" setup>
import { ref, toRefs, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Filter, type EncyclopediaInfoPanels } from '@/config/hooks'
import { applyFilters } from '@/hooks'
import { albumStore } from '@/stores/albumStore'
import { encyclopediaService } from '@/services/encyclopediaService'
import { useThirdPartyServices } from '@/composables/useThirdPartyServices'
import { defineAsyncComponent, hasVisibleText } from '@/utils/helpers'

import AlbumThumbnail from '@/components/ui/album-artist/AlbumOrArtistThumbnail.vue'
import AlbumArtistInfo from '@/components/ui/album-artist/AlbumOrArtistInfo.vue'
import ParagraphSkeleton from '@/components/ui/ParagraphSkeleton.vue'

const props = withDefaults(defineProps<{ album: Album; mode?: EncyclopediaDisplayMode }>(), { mode: 'aside' })

const TrackList = defineAsyncComponent(() => import('@/components/album/AlbumTrackList.vue'))

const { t } = useI18n()
const { album, mode } = toRefs(props)

const emit = defineEmits<{ (e: 'empty'): void }>()

const panel = applyFilters<EncyclopediaInfoPanels>(Filter.ENCYCLOPEDIA_INFO, {}).album

const { useMusicBrainz, useLastfm, useSpotify } = useThirdPartyServices()

const loading = ref(false)
const info = ref<AlbumInfo | null>(null)

watch(
  album,
  async () => {
    if (panel) {
      return
    }

    info.value = null

    if (useMusicBrainz.value || useLastfm.value || useSpotify.value || album.value.description) {
      loading.value = true
      info.value = await encyclopediaService.fetchForAlbum(album.value)
      loading.value = false

      if (!info.value?.wiki || (!hasVisibleText(info.value.wiki.full) && !info.value.tracks?.length)) {
        emit('empty')
      }
    }
  },
  { immediate: true, deep: true },
)
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';
:deep(.play-icon) {
  @apply scale-[3];
}
</style>
