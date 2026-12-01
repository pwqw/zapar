import { afterEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { consentService } from '@/services/consentService'
import { consentStore } from './consentStore'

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

describe('consentStore', () => {
  const h = createHarness()

  afterEach(() => {
    consentStore.state.pending = false
    consentStore.state.loaded = false
    consentStore.state.gateOpen = false
    consentStore.state.configuration = null
  })

  it('opens the gate and loads the configuration when consent is pending', async () => {
    h.mock(consentService, 'getStatus').mockResolvedValue({
      pending: true,
      required: ['terms', 'privacy'],
      version: '1',
      fingerprint: 'fingerprint',
    })
    h.mock(consentService, 'getConfiguration').mockResolvedValue(configuration)

    await consentStore.init()

    expect(consentStore.state.pending).toBe(true)
    expect(consentStore.state.loaded).toBe(true)
    expect(consentStore.state.gateOpen).toBe(true)
    expect(consentStore.state.configuration).toEqual(configuration)
  })

  it('keeps the gate closed when the account is up to date', async () => {
    h.mock(consentService, 'getStatus').mockResolvedValue({
      pending: false,
      required: ['terms', 'privacy'],
      version: '1',
      fingerprint: 'fingerprint',
    })
    const configurationMock = h.mock(consentService, 'getConfiguration')

    await consentStore.init()

    expect(consentStore.state.pending).toBe(false)
    expect(consentStore.state.gateOpen).toBe(false)
    expect(configurationMock).not.toHaveBeenCalled()
  })

  it('marks the account as accepted', () => {
    consentStore.state.pending = true
    consentStore.state.gateOpen = true

    consentStore.markAccepted()

    expect(consentStore.state.pending).toBe(false)
    expect(consentStore.state.gateOpen).toBe(false)
  })
})
