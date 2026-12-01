<template>
  <div class="space-y-4">
    <FormRow v-for="row in rows" :key="row.id">
      <component :is="row.component" v-bind="row.props" />
    </FormRow>
  </div>
</template>

<script lang="ts" setup>
import isMobile from 'ismobilejs'
import type { Component } from 'vue'
import { computed, toRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { Filter } from '@/config/hooks'
import { applyFilters } from '@/hooks'
import { commonStore } from '@/stores/commonStore'
import { useAuthorization } from '@/composables/useAuthorization'
import { useKoelPlus } from '@/composables/useKoelPlus'
import { usePolicies } from '@/composables/usePolicies'
import { canUploadFromThisDevice } from '@/utils/uploadAccess'

import FormRow from '@/components/ui/form/FormRow.vue'
import PreferenceToggleRow from '@/components/profile-preferences/PreferenceToggleRow.vue'
import TranscodingPreferenceRow from '@/components/profile-preferences/TranscodingPreferenceRow.vue'
import CrossfadePreferenceRow from '@/components/profile-preferences/CrossfadePreferenceRow.vue'

export interface PreferenceRow {
  id: string
  component: Component
  props?: Record<string, unknown>
}

const onMobile = isMobile.any
const { t } = useI18n()
const { isPlus } = useKoelPlus()
const { currentUser } = useAuthorization()
const { currentUserCan } = usePolicies()
const canUpload = canUploadFromThisDevice()

const isGuest = computed(() => currentUser.value.role === 'guest')
const showTranscodingOption = toRef(commonStore.state, 'supports_transcoding')

const formatMediaTypeList = (types: string[], separatorKey: string) => {
  const translated = types.map(type => t(`preferences.mediaType.${type}`))

  return `${translated.slice(0, -1).join(', ')}${t(separatorKey)}${translated[translated.length - 1]}`
}

const includePublicMediaLabel = computed(() => {
  const types = ['songs', 'albums', 'artists']

  if (commonStore.state.uses_radio) {
    types.push('radioStations')
  }

  return t('preferences.showOthersPublicMediaTypes', {
    types: formatMediaTypeList(types, 'preferences.listSeparatorAnd'),
  })
})

const continuousPlaybackLabel = computed(() => {
  const types = ['playlist', 'album', 'artist', 'genre']

  if (commonStore.state.uses_podcasts) {
    types.push('podcast')
  }

  if (commonStore.state.uses_media_browser) {
    types.push('folder')
  }

  const playable = commonStore.state.uses_podcasts
    ? t('preferences.playableSongOrEpisode')
    : t('preferences.playableSong')

  return t('preferences.continuousPlaybackDescriptionWithPlayable', {
    playable,
    types: formatMediaTypeList(types, 'preferences.listSeparatorOr'),
  })
})

const toggleRow = (
  preference: string,
  label: string,
  name?: string,
  options: { disabled?: boolean; help?: string } = {},
): PreferenceRow => ({
  id: preference,
  component: PreferenceToggleRow,
  props: { preference, label, name, ...options },
})

const makeUploadsPublicDisabled = computed(() => !currentUser.value.verified)

const rows = computed(() =>
  applyFilters<PreferenceRow[]>(Filter.PREFERENCE_ROWS, [
    ...(isPlus.value && currentUserCan.uploadSongs()
      ? [
          toggleRow('make_uploads_public', t('preferences.makeUploadedPublic'), undefined, {
            disabled: makeUploadsPublicDisabled.value,
            help: makeUploadsPublicDisabled.value ? t('preferences.makeUploadedPublicRequiresVerified') : undefined,
          }),
        ]
      : []),
    ...(canUpload ? [toggleRow('detect_duplicate_uploads', t('preferences.detectDuplicates'))] : []),
    ...(isPlus.value && !isGuest.value ? [toggleRow('include_public_media', includePublicMediaLabel.value)] : []),
    toggleRow('continuous_playback', continuousPlaybackLabel.value),
    ...(onMobile
      ? [toggleRow('show_now_playing_notification', t('preferences.showNowPlayingNotification'), 'notify')]
      : []),
    ...(!onMobile ? [toggleRow('confirm_before_closing', t('preferences.confirmClosing'), 'confirm_closing')] : []),
    ...(showTranscodingOption.value ? [{ id: 'transcoding', component: TranscodingPreferenceRow }] : []),
    toggleRow('stream_lossless_when_supported', t('preferences.streamLossless')),
    toggleRow('show_album_art_overlay', t('preferences.showAlbumArtOverlay')),
    ...(isPlus.value
      ? [
          toggleRow('normalize_volume', t('preferences.normalizeVolume')),
          toggleRow('show_waveform', t('preferences.showWaveform')),
        ]
      : []),
    { id: 'crossfade', component: CrossfadePreferenceRow },
  ]),
)
</script>
