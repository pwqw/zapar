import { screen } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'
import Component from './AnonymousSessionBanner.vue'

describe('anonymousSessionBanner.vue', () => {
  const h = createHarness()

  afterEach(() => {
    anonymousSessionStore.state.showAuthScreen = false
  })

  it('renders nothing for a regular user', () => {
    h.actingAsUser()

    h.render(Component)

    expect(screen.queryByRole('status')).toBeNull()
  })

  it('tells the anonymous user that only public content is available', () => {
    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)

    h.render(Component)

    const status = screen.getByRole('status')

    expect(status.textContent).toContain("You're listening without an account. Only public content is available.")
    screen.getByRole('button', { name: 'Create account' })
  })

  it('opens the account screen from the banner and cannot be dismissed', async () => {
    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)

    h.render(Component)
    await h.user.click(screen.getByRole('button', { name: 'Create account' }))

    expect(anonymousSessionStore.state.showAuthScreen).toBe(true)
    expect(screen.queryByRole('button', { name: /dismiss|close/i })).toBeNull()
  })
})
