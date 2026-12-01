import { screen, waitFor } from '@testing-library/vue'
import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { consentService } from '@/services/consentService'
import { authService } from '@/services/authService'
import { anonymousSessionStore } from '@/features/anonymous/stores/anonymousSessionStore'
import { anonymousService } from '@/features/anonymous/services/anonymousService'
import Component from './AnonymousConsentDialog.vue'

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

describe('anonymousConsentDialog.vue', () => {
  const h = createHarness({
    authenticated: false,
  })

  afterEach(() => {
    anonymousSessionStore.state.consentConfiguration = null
    anonymousSessionStore.state.consentConfigurationError = false
  })

  const renderOpenDialog = async (loadedConfiguration: ConsentConfiguration = configuration) => {
    h.mock(consentService, 'getConfiguration').mockResolvedValue(loadedConfiguration)

    const rendered = h.render(Component, {
      props: { open: true },
    })

    await waitFor(() => expect(document.activeElement).toBe(screen.getByRole('heading', { name: 'Listen as a guest' })))

    return rendered
  }

  it('does not start a session without the single consent and focuses the checkbox', async () => {
    const startMock = h.mock(anonymousService, 'startListening')

    await renderOpenDialog()

    await h.user.click(screen.getByRole('button', { name: 'Start listening' }))

    expect(startMock).not.toHaveBeenCalled()
    await waitFor(() => screen.getByText('Accept the terms and the privacy policy to create your account.'))
    expect(document.activeElement).toBe(screen.getByRole('checkbox'))
  })

  it('starts the session with the single consent and stores the composite token', async () => {
    const startMock = h
      .mock(anonymousService, 'startListening')
      .mockResolvedValue({ token: 'anonymous-token', 'audio-token': 'audio-token' })
    const setTokenMock = h.mock(authService, 'setTokensUsingCompositeToken')

    const rendered = await renderOpenDialog()

    await h.user.click(screen.getByRole('checkbox'))

    await h.user.click(screen.getByRole('button', { name: 'Start listening' }))

    await waitFor(() =>
      expect(startMock).toHaveBeenCalledWith({
        terms: true,
        privacy: true,
        locale: 'en',
      }),
    )

    await waitFor(() =>
      expect(setTokenMock).toHaveBeenCalledWith({ token: 'anonymous-token', 'audio-token': 'audio-token' }),
    )
    await waitFor(() => expect(rendered.emitted()['update:open']).toBeTruthy())
    expect(rendered.emitted()['update:open']![0]).toEqual([false])
  })

  it('disables the submission and shows the shared error when the legal links are invalid', async () => {
    await renderOpenDialog({
      ...configuration,
      configured: false,
      links: {
        terms: { url: null, state: 'invalid' },
        privacy: { url: null, state: 'missing' },
      },
    })

    screen.getByText('The Terms of service link is not valid.')
    expect(screen.getByRole('button', { name: 'Start listening' }).hasAttribute('disabled')).toBe(true)
  })

  it('shows a retry when the consent configuration fails and keeps the marked checks after recovering', async () => {
    const getConfiguration = h.mock(consentService, 'getConfiguration').mockRejectedValue(new Error('offline'))

    h.render(Component, {
      props: { open: true },
    })

    await waitFor(() => expect(document.activeElement).toBe(screen.getByRole('heading', { name: 'Listen as a guest' })))

    screen.getByRole('alert')
    screen.getByText("We couldn't load the legal consent. Try again.")
    expect(screen.getByRole('button', { name: 'Start listening' }).hasAttribute('disabled')).toBe(true)

    for (const checkbox of screen.getAllByRole('checkbox')) {
      await h.user.click(checkbox)
    }

    getConfiguration.mockResolvedValue(configuration)

    await h.user.click(screen.getByRole('button', { name: 'Retry' }))

    await waitFor(() => expect(screen.queryByText("We couldn't load the legal consent. Try again.")).toBeNull())

    for (const checkbox of screen.getAllByRole('checkbox')) {
      expect((checkbox as HTMLInputElement).checked).toBe(true)
    }

    expect(screen.getByRole('button', { name: 'Start listening' }).hasAttribute('disabled')).toBe(false)
  })

  it('keeps the dialog open and the checks in place when starting the session fails', async () => {
    h.mock(anonymousService, 'startListening').mockRejectedValue(new Error('offline'))

    const rendered = await renderOpenDialog()

    for (const checkbox of screen.getAllByRole('checkbox')) {
      await h.user.click(checkbox)
    }

    await h.user.click(screen.getByRole('button', { name: 'Start listening' }))

    await waitFor(() => screen.getByText("We couldn't start the guest session. Try again."))
    expect(rendered.emitted()['update:open']).toBeUndefined()
    expect((screen.getAllByRole('checkbox')[0] as HTMLInputElement).checked).toBe(true)
  })

  it('closes when the cancel event is requested while idle', async () => {
    const rendered = await renderOpenDialog()

    const dialog = screen.getByRole('dialog')
    const cancelEvent = new Event('cancel', { cancelable: true })
    dialog.dispatchEvent(cancelEvent)

    expect(cancelEvent.defaultPrevented).toBe(true)
    await waitFor(() => expect(rendered.emitted()['update:open']).toBeTruthy())
  })
})
