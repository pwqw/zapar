import type { MaybeRefOrGetter } from 'vue'
import { computed, toValue } from 'vue'
import { clientUrl } from '@/utils/clientUrl'

type ShareableResource = {
  id: string
  is_public?: boolean
  is_shareable?: boolean
}

const SHARE_PATHS: Record<string, (id: string) => string> = {
  album: id => `/albums/${id}`,
  artist: id => `/artists/${id}`,
  playlist: id => `/playlists/${id}`,
  podcast: id => `/podcasts/${id}`,
  episode: id => `/episodes/${id}`,
  'radio-station': id => `/radio/stations/${id}`,
  document: id => `/document/${id}`,
}

export const useResourceShare = (
  resource: MaybeRefOrGetter<ShareableResource>,
  resourceType: MaybeRefOrGetter<string>,
) => {
  const path = computed(() => SHARE_PATHS[toValue(resourceType)]?.(toValue(resource).id))
  const isVisible = computed(() => path.value !== undefined)

  const canShare = computed(() => {
    if (!isVisible.value) {
      return false
    }

    if (toValue(resourceType) === 'playlist') {
      return false
    }

    if (toValue(resourceType) === 'radio-station') {
      return toValue(resource).is_public === true
    }

    if (['album', 'artist'].includes(toValue(resourceType))) {
      return toValue(resource).is_shareable === true
    }

    return true
  })

  const shareUrl = computed(() => (path.value ? clientUrl(path.value) : ''))

  return { isVisible, canShare, shareUrl }
}
