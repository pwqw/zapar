import { defineComponent } from 'vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { Filter } from '@/config/hooks'
import { applyFilters } from '@/hooks'
import { usePolicies } from '@/composables/usePolicies'
import { registerAnonymousFilters } from './filters'

const section = (id: string) => ({ id, component: defineComponent({ template: '<li />' }) })

describe('anonymous feature filters', () => {
  registerAnonymousFilters()

  const h = createHarness()

  it('denies every policy for an anonymous session', () => {
    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)

    const { currentUserCan } = usePolicies()

    expect(currentUserCan.uploadSongs()).toBe(false)
    expect(currentUserCan.manageSettings()).toBe(false)
    expect(currentUserCan.manageUsers()).toBe(false)
    expect(currentUserCan.createEmbeds()).toBe(false)
  })

  it('leaves the policies untouched for a real user', () => {
    h.actingAsAdmin()

    expect(usePolicies().currentUserCan.uploadSongs()).toBe(true)
  })

  it('keeps only playback, queue and removal actions in the anonymous playable context menu', () => {
    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)

    const ids = applyFilters<Array<{ id: string }>>(Filter.PLAYABLE_CONTEXT_MENU_SECTIONS, [
      section('playback'),
      section('add-to'),
      section('favorite'),
      section('hide'),
      section('rating'),
      section('remove'),
      section('visibility'),
      section('share'),
      section('manage'),
      section('musicbrainz'),
    ]).map(playableSection => playableSection.id)

    expect(ids).toEqual(['playback', 'add-to', 'remove'])
  })
})
