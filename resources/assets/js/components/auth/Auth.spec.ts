import { defineComponent } from 'vue'
import { screen, waitFor } from '@testing-library/vue'
import { afterEach, describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { MessageToasterStub } from '@/__tests__/stubs'
import { authService } from '@/services/authService'
import { consentService } from '@/services/consentService'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'
import AnonymousLoginButton from '@/features/anonymous/components/AnonymousLoginButton.vue'
import { addToHookSlot, removeFilter } from '@/hooks'
import Component from './Auth.vue'

describe('auth.vue', () => {
  const h = createHarness({
    authenticated: false,
  })

  afterEach(() => {
    window.KOEL.sso_providers = []
    window.KOEL.sso_redirect = null
    delete window.KOEL.allow_anonymous
    delete window.KOEL.two_factor_login_token
    authService.clearAnonymousSessionExpiredNotice()
    anonymousSessionStore.state.consentConfiguration = null
    anonymousSessionStore.state.consentConfigurationError = false
  })

  const renderAndSubmitCredentials = async () => {
    const rendered = h.render(Component)

    await h.type(await screen.findByPlaceholderText('Your email address'), 'john@doe.com')
    await h.type(screen.getByPlaceholderText('Your password'), 'secret')
    await h.user.click(screen.getByTestId('submit'))

    return rendered
  }

  it('renders the credentials form by default', async () => {
    h.render(Component)

    await screen.findByTestId('login-form')
  })

  it('keeps the single-column layout when nothing is registered in the side slot', async () => {
    h.render(Component)

    await screen.findByTestId('login-form')

    const layout = screen.getByTestId('auth-layout')
    const wrapper = layout.firstElementChild as HTMLElement
    const contentColumn = wrapper.firstElementChild as HTMLElement

    expect(screen.queryByTestId('auth-side-slot')).toBeNull()
    expect(layout.classList.contains('h-dvh')).toBe(true)
    expect(layout.classList.contains('overflow-y-auto')).toBe(true)
    expect(wrapper.classList.contains('m-auto')).toBe(true)
    expect(wrapper.classList.contains('flex-col')).toBe(true)
    expect(contentColumn.contains(screen.getByTestId('login-form'))).toBe(true)
  })

  it('stacks the side slot above the form on mobile and forms columns on desktop', async () => {
    const handle = addToHookSlot(
      'login.side',
      defineComponent({ template: '<p data-testid="login-side-content">Side cover</p>' }),
    )

    h.render(Component)

    await screen.findByTestId('login-side-content')

    const form = await screen.findByTestId('login-form')
    const content = screen.getByTestId('auth-layout').firstElementChild as HTMLElement
    const sideSlot = screen.getByTestId('auth-side-slot')

    expect(screen.getByTestId('login-side-content').closest('[data-testid="auth-side-slot"]')).toBeTruthy()
    expect(content.classList.contains('flex-col')).toBe(true)
    expect(content.classList.contains('md:flex-row')).toBe(true)
    expect(sideSlot.nextElementSibling?.contains(form)).toBe(true)

    removeFilter(handle)
  })

  it('renders the brand logo exactly once', async () => {
    h.render(Component)

    await screen.findByTestId('login-form')

    expect(screen.getAllByAltText('Logo')).toHaveLength(1)
  })

  it('keeps the login form accessible when the side slot is registered', async () => {
    const handle = addToHookSlot(
      'login.side',
      defineComponent({ template: '<p data-testid="login-side-content">Side cover</p>' }),
    )

    h.render(Component)

    await screen.findByTestId('login-form')
    screen.getByPlaceholderText('Your email address')
    screen.getByPlaceholderText('Your password')
    screen.getByTestId('submit')

    removeFilter(handle)
  })

  it('re-emits loggedIn from the credentials form', async () => {
    h.mock(authService, 'login')
    const { emitted } = await renderAndSubmitCredentials()
    await h.tick()

    expect(emitted().loggedIn).toBeTruthy()
  })

  it('shows the two-factor challenge when a challenge is required', async () => {
    h.mock(authService, 'login').mockResolvedValue({ login_token: 'login-token-abc' })
    await renderAndSubmitCredentials()

    await screen.findByTestId('two-factor-challenge-form')
    expect(screen.queryByTestId('login-form')).toBeNull()
  })

  it('returns to the credentials form when the two-factor challenge is cancelled', async () => {
    h.mock(authService, 'login').mockResolvedValue({ login_token: 'login-token-abc' })
    await renderAndSubmitCredentials()

    await h.user.click(await screen.findByTestId('cancel'))

    await screen.findByTestId('login-form')
  })

  it('shows the forgot-password form', async () => {
    h.render(Component)

    await h.user.click(await screen.findByText('Forgot password?'))

    await screen.findByTestId('forgot-password-form')
    expect(screen.queryByTestId('login-form')).toBeNull()
  })

  it('returns to the credentials form when forgot-password is cancelled', async () => {
    h.render(Component)

    await h.user.click(await screen.findByText('Forgot password?'))
    await h.user.click(await screen.findByText('Cancel'))

    await screen.findByTestId('login-form')
  })

  it('shows the SSO login options', async () => {
    window.KOEL.sso_providers = ['Google']

    h.render(Component, {
      global: {
        stubs: {
          GoogleLoginButton: h.stub('google-login-button'),
        },
      },
    })

    await waitFor(() => screen.getByTestId('google-login-button'))
  })

  it('renders what is added to the login-form footer slot', async () => {
    const handle = addToHookSlot(
      'login-form.footer',
      defineComponent({ template: '<button data-testid="extra-login-button" type="button" />' }),
    )

    h.render(Component)

    await screen.findByTestId('extra-login-button')

    removeFilter(handle)
  })

  it('does not submit the login form when the consent dialog submits', async () => {
    window.KOEL.allow_anonymous = true
    h.mock(consentService, 'getConfiguration').mockResolvedValue({
      configured: true,
      version: '1',
      fingerprint: 'fingerprint',
      links: {
        terms: { url: 'https://example.com/terms', state: 'ok' },
        privacy: { url: 'https://example.com/privacy', state: 'ok' },
      },
      texts: { terms: null, privacy: null },
    })
    const loginMock = h.mock(authService, 'login')

    const handle = addToHookSlot('login-form.footer', AnonymousLoginButton)
    h.render(Component)

    await h.user.click(await screen.findByTestId('anonymous-login'))

    const submitConsent = await screen.findByRole('button', { name: 'Start listening' })
    await waitFor(() => expect(submitConsent.hasAttribute('disabled')).toBe(false))
    submitConsent.focus()
    await h.user.keyboard('{Enter}')

    expect(loginMock).not.toHaveBeenCalled()

    removeFilter(handle)
  })

  it('opens on the two-factor challenge when the page carries a pending one', async () => {
    window.KOEL.two_factor_login_token = 'login-token-abc'
    h.render(Component)

    await screen.findByTestId('two-factor-challenge-form')
    expect(screen.queryByTestId('login-form')).toBeNull()
  })

  it('shows the expired guest session notice once', async () => {
    const warning = vi.fn()
    const originalWarning = MessageToasterStub.value.warning
    MessageToasterStub.value.warning = warning
    authService.setAnonymousSessionExpiredNotice()

    h.render(Component)
    await h.tick()

    expect(warning).toHaveBeenCalledWith('Your guest session expired. Start again or create an account.')
    expect(authService.hasAnonymousSessionExpiredNotice()).toBe(false)

    MessageToasterStub.value.warning = originalWarning
  })

  it('remembers the SSO destination for after the two-factor challenge', () => {
    window.KOEL.sso_redirect = '/music/browse'
    const setRedirectMock = h.mock(authService, 'setRedirect')

    h.render(Component)

    expect(setRedirectMock).toHaveBeenCalledWith('/music/browse')
  })
})
