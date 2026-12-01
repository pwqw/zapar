import { screen } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { Filter } from '@/config/hooks'
import { addFilter, removeFilter } from '@/hooks'
import type { HookHandle } from '@/hooks'
import en from '@/features/share-metadata/locales/en.json'
import Component from './LegacyLinkWarning.vue'

describe('legacyLinkWarning.vue', () => {
  const h = createHarness()

  let blockSharing: HookHandle | null = null

  afterEach(() => {
    window.KOEL.clean_urls = false

    if (blockSharing) {
      removeFilter(blockSharing)
      blockSharing = null
    }
  })

  const renderWarning = (playable: Playable) => {
    h.render(Component, { props: { playables: [playable] } })
  }

  it('warns that the legacy link does not generate a preview', () => {
    window.KOEL.clean_urls = false

    renderWarning(h.factory('episode').make())

    screen.getByText(en.shareMetadata.legacy_link_warning)
  })

  it('stays hidden with clean URLs', () => {
    window.KOEL.clean_urls = true

    renderWarning(h.factory('episode').make())

    expect(screen.queryByText(en.shareMetadata.legacy_link_warning)).toBeNull()
  })

  it('stays hidden for a playable that cannot be shared', () => {
    window.KOEL.clean_urls = false
    blockSharing = addFilter<boolean>(Filter.PLAYABLE_CAN_BE_SHARED, () => false)

    renderWarning(h.factory('episode').make())

    expect(screen.queryByText(en.shareMetadata.legacy_link_warning)).toBeNull()
  })

  it('stays hidden for a private song', () => {
    window.KOEL.clean_urls = false

    renderWarning(h.factory('song').make({ is_public: false }))

    expect(screen.queryByText(en.shareMetadata.legacy_link_warning)).toBeNull()
  })

  it('warns for a podcast episode in Plus', async () => {
    window.KOEL.clean_urls = false

    await h.withPlusEdition(async () => {
      renderWarning(h.factory('episode').make())

      screen.getByText(en.shareMetadata.legacy_link_warning)
    })
  })
})
