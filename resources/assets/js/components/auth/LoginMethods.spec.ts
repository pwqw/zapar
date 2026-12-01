import { defineComponent } from 'vue'
import { screen } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { addToHookSlot, removeFilter } from '@/hooks'
import Component from './LoginMethods.vue'

const SsoLoginOptionsStub = defineComponent({
  emits: ['loggedIn', 'twoFactorRequired'],
  template: '<button data-testid="sso-success" type="button" @click="$emit(\'loggedIn\')">SSO</button>',
})

describe('loginMethods.vue', () => {
  const h = createHarness({ authenticated: false })

  afterEach(() => {
    window.KOEL.sso_providers = []
    delete window.KOEL.allow_anonymous
  })

  const renderWithSso = () =>
    h.render(Component, {
      global: {
        stubs: {
          SsoLoginOptions: SsoLoginOptionsStub,
        },
      },
    })

  it('shows the divider when a sign-in method is available', () => {
    window.KOEL.sso_providers = ['Google']

    renderWithSso()

    screen.getByTestId('sso-success')
    screen.getByTestId('login-methods-divider')
  })

  it('keeps rendering the footer hook without a divider when no method is available', () => {
    const handle = addToHookSlot(
      'login-form.footer',
      defineComponent({ template: '<button data-testid="extra-login" type="button" />' }),
    )

    h.render(Component)

    screen.getByTestId('extra-login')
    expect(screen.queryByTestId('login-methods-divider')).toBeNull()

    removeFilter(handle)
  })

  it('shows the divider for the anonymous method without SSO providers', () => {
    window.KOEL.allow_anonymous = true

    h.render(Component)

    screen.getByTestId('login-methods-divider')
  })

  it('re-emits a successful SSO login', async () => {
    window.KOEL.sso_providers = ['Google']

    const { emitted } = renderWithSso()

    await h.user.click(screen.getByTestId('sso-success'))

    expect(emitted().loggedIn).toBeTruthy()
  })
})
