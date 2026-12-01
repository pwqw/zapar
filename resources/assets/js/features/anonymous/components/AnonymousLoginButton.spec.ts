import { screen } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'
import Component from './AnonymousLoginButton.vue'

describe('anonymousLoginButton.vue', () => {
  const h = createHarness({ authenticated: false })

  afterEach(() => {
    delete window.KOEL.allow_anonymous
    anonymousSessionStore.state.showAuthScreen = false
    anonymousSessionStore.state.consentConfiguration = null
  })

  it('renders nothing when the feature is disabled', () => {
    h.render(Component)

    expect(screen.queryByRole('button', { name: "I don't want an account!" })).toBeNull()
  })

  it('offers the full-width destructive anonymous action when the feature is enabled', () => {
    window.KOEL.allow_anonymous = true

    h.render(Component)

    const button = screen.getByRole('button', { name: "I don't want an account!" })

    expect(button.getAttribute('data-variant')).toBe('destructive')
    expect(button.classList.contains('w-full')).toBe(true)
  })

  it('hides the action inside the anonymous auth screen', () => {
    window.KOEL.allow_anonymous = true
    anonymousSessionStore.state.showAuthScreen = true

    h.render(Component)

    expect(screen.queryByRole('button', { name: "I don't want an account!" })).toBeNull()
  })
})
