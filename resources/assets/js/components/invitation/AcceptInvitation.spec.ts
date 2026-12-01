import { defineComponent } from 'vue'
import { screen, waitFor } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import factory from '@/__tests__/factory'
import { consentService } from '@/services/consentService'
import { invitationService } from '@/services/invitationService'
import { addToHookSlot, removeFilter } from '@/hooks'
import Component from './AcceptInvitation.vue'

const configuration: ConsentConfiguration = {
  configured: true,
  version: '1',
  fingerprint: 'fingerprint',
  links: {
    terms: { url: 'https://example.com/terms', state: 'ok' },
    privacy: { url: 'https://example.com/privacy', state: 'ok' },
  },
  texts: { terms: null, privacy: null },
}

const prospect = () => factory('user').state('prospect').make()

describe('acceptInvitation.vue', () => {
  const h = createHarness()

  it('accepts invitation', async () => {
    const getProspectMock = h.mock(invitationService, 'getUserProspect').mockResolvedValue(prospect())
    h.mock(consentService, 'getConfiguration').mockResolvedValue(configuration)

    const acceptMock = h.mock(invitationService, 'accept').mockResolvedValue({
      token: 'my-api-token',
      'audio-token': 'my-audio-token',
    })

    h.visit('/invitation/accept/73a36cfd-4afd-48ae-b031-ae5488858375').render(Component)

    await waitFor(() => expect(getProspectMock).toHaveBeenCalledWith('73a36cfd-4afd-48ae-b031-ae5488858375'))
    await h.tick(2)

    await h.type(screen.getByTestId('name'), 'Bruce Dickinson')
    await h.type(screen.getByTestId('password'), 'top-secret')

    for (const checkbox of screen.getAllByRole('checkbox')) {
      await h.user.click(checkbox)
    }

    await h.user.click(screen.getByTestId('submit'))

    expect(acceptMock).toHaveBeenCalledWith('73a36cfd-4afd-48ae-b031-ae5488858375', 'Bruce Dickinson', 'top-secret', {
      accept_terms: true,
      accept_privacy: true,
    })
  })

  it('does not accept the invitation without the single consent', async () => {
    h.mock(invitationService, 'getUserProspect').mockResolvedValue(prospect())
    h.mock(consentService, 'getConfiguration').mockResolvedValue(configuration)
    const acceptMock = h.mock(invitationService, 'accept')

    h.visit('/invitation/accept/73a36cfd-4afd-48ae-b031-ae5488858375').render(Component)
    await h.tick(2)

    await h.type(screen.getByTestId('name'), 'Bruce Dickinson')
    await h.type(screen.getByTestId('password'), 'top-secret')
    await h.user.click(screen.getByTestId('submit'))

    expect(acceptMock).not.toHaveBeenCalled()
    screen.getByText('Accept the terms and the privacy policy to create your account.')
    expect(document.activeElement).toBe(screen.getByRole('checkbox'))
  })

  it('disables the submit button when the legal links are missing', async () => {
    h.mock(invitationService, 'getUserProspect').mockResolvedValue(prospect())
    h.mock(consentService, 'getConfiguration').mockResolvedValue({
      ...configuration,
      configured: false,
      links: {
        terms: { url: null, state: 'missing' },
        privacy: { url: null, state: 'missing' },
      },
    })

    h.visit('/invitation/accept/73a36cfd-4afd-48ae-b031-ae5488858375').render(Component)
    await h.tick(2)

    screen.getByText('Registration is unavailable until the legal links are configured.')
    expect(screen.getByTestId('submit').hasAttribute('disabled')).toBe(true)
  })

  it('renders what hooks add below the form, with the invitee email', async () => {
    h.mock(invitationService, 'getUserProspect').mockResolvedValue(
      factory('user').state('prospect').make({ email: 'invitee@koel.test' }),
    )

    const handle = addToHookSlot(
      'accept-invitation-form.footer',
      defineComponent({
        props: { email: { type: String, required: true } },
        template: '<p data-testid="hooked">{{ email }}</p>',
      }),
    )

    h.visit('/invitation/accept/73a36cfd-4afd-48ae-b031-ae5488858375').render(Component)

    expect((await screen.findByTestId('hooked')).textContent).toBe('invitee@koel.test')

    removeFilter(handle)
  })
})
