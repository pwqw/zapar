import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { useAnonymousSession } from './useAnonymousSession'

describe('useAnonymousSession', () => {
  const h = createHarness()

  it('is anonymous for a session marked as anonymous', () => {
    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)

    expect(useAnonymousSession().isAnonymous.value).toBe(true)
  })

  it('is not anonymous for a regular user', () => {
    h.actingAsUser()

    expect(useAnonymousSession().isAnonymous.value).toBe(false)
  })
})
