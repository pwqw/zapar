import type { Component } from 'vue'
import { Filter } from '@/config/hooks'
import { addFilter } from '@/hooks'
import { useAnonymousSession } from '@/features/anonymous/composables/useAnonymousSession'

type PolicyCheck = (...args: any[]) => boolean
type Policies = Record<string, PolicyCheck>

interface PlayableContextMenuSection {
  id: string
  component: Component
}

const ANONYMOUS_HIDDEN_CONTEXT_MENU_SECTIONS = new Set([
  'favorite',
  'hide',
  'rating',
  'visibility',
  'share',
  'manage',
  'musicbrainz',
])

const { isAnonymous } = useAnonymousSession()

export const filterPoliciesForAnonymous = (policies: Policies): Policies =>
  Object.fromEntries(
    Object.entries(policies).map(([name, check]) => [name, (...args: any[]) => !isAnonymous.value && check(...args)]),
  )

export const filterPlayableContextMenuSectionsForAnonymous = (sections: PlayableContextMenuSection[]) => {
  if (!isAnonymous.value) {
    return sections
  }

  return sections.filter(section => !ANONYMOUS_HIDDEN_CONTEXT_MENU_SECTIONS.has(section.id))
}

export const registerAnonymousFilters = () => {
  addFilter(Filter.POLICIES, filterPoliciesForAnonymous)
  addFilter(Filter.PLAYABLE_CONTEXT_MENU_SECTIONS, filterPlayableContextMenuSectionsForAnonymous)
}
