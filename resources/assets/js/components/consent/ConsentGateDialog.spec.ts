import { afterEach, describe, expect, it } from 'vite-plus/test'
import { screen, waitFor } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import { consentService } from '@/services/consentService'
import { consentStore } from '@/stores/consentStore'
import { eventBus } from '@/utils/eventBus'
import Component from './ConsentGateDialog.vue'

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

describe('consentGateDialog.vue', () => {
  const h = createHarness()

  afterEach(() => {
    consentStore.state.gateOpen = false
    consentStore.state.pending = false
    consentStore.state.loaded = false
    consentStore.state.configuration = null
  })

  const openGate = () => {
    consentStore.state.configuration = configuration
    consentStore.state.pending = true
    consentStore.state.gateOpen = true
  }

  it('accepts with the single consent checkbox and closes the gate', async () => {
    openGate()

    const acceptMock = h
      .mock(consentService, 'accept')
      .mockResolvedValue({ pending: false, accepted_at: '2026-01-01T00:00:00Z' })

    h.render(Component)
    await h.tick(2)

    await h.user.click(screen.getByRole('checkbox'))
    await h.user.click(screen.getByRole('button', { name: 'Accept and continue' }))

    await waitFor(() => expect(consentStore.state.gateOpen).toBe(false))
    expect(acceptMock).toHaveBeenCalledOnce()
  })

  it('submits the terms and the privacy policy when the single checkbox is enabled', async () => {
    openGate()

    const acceptMock = h
      .mock(consentService, 'accept')
      .mockResolvedValue({ pending: false, accepted_at: '2026-01-01T00:00:00Z' })

    h.render(Component)
    await h.tick(2)

    await h.user.click(screen.getByRole('checkbox'))
    await h.user.click(screen.getByRole('button', { name: 'Accept and continue' }))

    await waitFor(() => expect(acceptMock).toHaveBeenCalledWith({ terms: true, privacy: true }))
  })

  it('does not submit without the single consent and focuses the checkbox', async () => {
    openGate()

    const acceptMock = h.mock(consentService, 'accept')

    h.render(Component)
    await h.tick(2)

    await h.user.click(screen.getByRole('button', { name: 'Accept and continue' }))

    expect(acceptMock).not.toHaveBeenCalled()
    screen.getByText('Accept the terms and the privacy policy to create your account.')
    expect(document.activeElement).toBe(screen.getByRole('checkbox'))
  })

  it('focuses the title when the gate opens', async () => {
    openGate()

    h.render(Component)
    await h.tick(2)

    await waitFor(() =>
      expect(document.activeElement).toBe(screen.getByRole('heading', { name: 'We updated our legal terms' })),
    )
  })

  it('keeps the dialog open when the cancel event is requested', async () => {
    openGate()

    h.render(Component)
    await h.tick(2)

    const dialog = screen.getByRole('dialog')
    const cancelEvent = new Event('cancel', { cancelable: true })
    dialog.dispatchEvent(cancelEvent)

    expect(cancelEvent.defaultPrevented).toBe(true)
    expect(consentStore.state.gateOpen).toBe(true)
  })

  it('returns focus to the previously focused element when the gate closes', async () => {
    h.mock(consentService, 'accept').mockResolvedValue({ pending: false, accepted_at: '2026-01-01T00:00:00Z' })

    const opener = document.createElement('button')
    opener.textContent = 'Open settings'
    document.body.append(opener)
    opener.focus()

    h.render(Component)
    await h.tick(1)

    openGate()
    await h.tick(2)

    await h.user.click(screen.getByRole('checkbox'))
    await h.user.click(screen.getByRole('button', { name: 'Accept and continue' }))

    await waitFor(() => expect(consentStore.state.gateOpen).toBe(false))
    expect(document.activeElement).toBe(opener)

    opener.remove()
  })

  it('signs out through the existing global flow', async () => {
    openGate()

    const emitMock = h.mock(eventBus, 'emit')

    h.render(Component)
    await h.tick(2)

    await h.user.click(screen.getByRole('button', { name: 'Sign out' }))

    expect(emitMock).toHaveBeenCalledWith('LOG_OUT')
  })
})
