import { screen } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { addToHookSlot, removeFilter } from '@/hooks'
import { authService } from '@/services/authService'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'
import AnonymousEscapeBar from '@/features/anonymous/components/AnonymousEscapeBar.vue'
import Component from './AnonymousAuthScreen.vue'

describe('anonymousAuthScreen.vue', () => {
  const h = createHarness()

  afterEach(() => {
    anonymousSessionStore.state.showAuthScreen = false
    authService.destroy()
  })

  it('offers an escape that returns to the shell and keeps the anonymous token', async () => {
    const slot = addToHookSlot('login.banner', AnonymousEscapeBar)

    h.actingAsUser(h.factory('user').state('current').make({ is_anonymous: true }) as CurrentUser)
    authService.setApiToken('anonymous-token')
    anonymousSessionStore.openAuthScreen()

    h.render(Component)

    await screen.findByTestId('login-form')
    await h.user.click(screen.getByRole('button', { name: 'Keep listening as a guest' }))

    expect(anonymousSessionStore.state.showAuthScreen).toBe(false)
    expect(authService.hasApiToken()).toBe(true)

    removeFilter(slot)
  })
})
