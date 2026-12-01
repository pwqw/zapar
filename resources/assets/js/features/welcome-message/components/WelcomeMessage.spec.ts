import { screen, waitFor, within } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import type { Component } from 'vue'
import { createHarness } from '@/__tests__/TestHarness'
import { addToHookSlot, removeFilter } from '@/hooks'
import { useWelcomeMessage } from '@/features/welcome-message/composables/useWelcomeMessage'
import { welcomeMessageService } from '@/features/welcome-message/services/welcomeMessageService'
import type { WelcomeMessagePayload } from '@/features/welcome-message/types'
import Auth from '@/components/auth/Auth.vue'
import ResetPasswordForm from '@/components/auth/ResetPasswordForm.vue'
import WelcomeMessage from './WelcomeMessage.vue'

const loginBannerPayload: WelcomeMessagePayload = {
  body: 'Bienvenido a {soporte}',
  variables: [{ name: 'soporte', url: 'https://help.test' }],
}

describe('welcomeMessage.vue', () => {
  const h = createHarness()

  let removeHook: (() => void) | undefined

  afterEach(() => {
    removeHook?.()
    removeHook = undefined
    delete window.KOEL.two_factor_login_token
  })

  const mockPayload = async (payload: WelcomeMessagePayload) => {
    const fetchMock = h.mock(welcomeMessageService, 'fetch').mockResolvedValue(payload)

    await useWelcomeMessage().refresh()

    return fetchMock
  }

  const mountWithBanner = async (component: Component, payload: WelcomeMessagePayload, path?: string) => {
    await mockPayload(payload)

    const handle = addToHookSlot('login.banner', WelcomeMessage)
    removeHook = () => removeFilter(handle)

    if (path) {
      h.visit(path)
    }

    return h.render(component)
  }

  it('shows the welcome message on the login screen', async () => {
    await mountWithBanner(Auth, loginBannerPayload)

    await screen.findByTestId('login-form')

    const banner = await screen.findByRole('note', { name: 'Welcome Message' })

    expect(banner.textContent).toContain('Bienvenido a soporte')
  })

  it('shows the welcome message during the two-factor challenge', async () => {
    window.KOEL.two_factor_login_token = 'login-token-abc'

    await mountWithBanner(Auth, loginBannerPayload)

    await screen.findByTestId('two-factor-challenge-form')
    await screen.findByRole('note', { name: 'Welcome Message' })
  })

  it('shows the welcome message on the forgot-password form', async () => {
    await mountWithBanner(Auth, loginBannerPayload)

    await h.user.click(await screen.findByText('Forgot password?'))

    await screen.findByTestId('forgot-password-form')
    await screen.findByRole('note', { name: 'Welcome Message' })
  })

  it('shows the welcome message on the reset-password screen', async () => {
    await mountWithBanner(ResetPasswordForm, loginBannerPayload, '/reset-password/Zm9vQGJhci5jb218bXktdG9rZW4=')

    await screen.findByRole('note', { name: 'Welcome Message' })
  })

  it('renders nothing when the stored body is empty', async () => {
    const fetchMock = await mockPayload({ body: null, variables: [] })

    h.render(WelcomeMessage)

    await waitFor(() => expect(fetchMock).toHaveBeenCalled())

    expect(screen.queryByRole('note')).toBeNull()
  })

  it('renders a saved message with an external and an internal link', async () => {
    await mockPayload({
      body: 'Lee {externo} y {interno}',
      variables: [
        { name: 'externo', url: 'https://x.test' },
        { name: 'interno', url: '/ayuda' },
      ],
    })

    h.render(WelcomeMessage)

    const banner = await screen.findByRole('note', { name: 'Welcome Message' })
    const external = within(banner).getByRole('link', { name: 'externo' })
    const internal = within(banner).getByRole('link', { name: 'interno' })

    expect(external.getAttribute('target')).toBe('_blank')
    expect(external.getAttribute('rel')).toBe('noopener noreferrer')
    expect(internal.hasAttribute('target')).toBe(false)
  })
})
