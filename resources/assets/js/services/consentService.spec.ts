import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { http } from '@/services/http'
import { consentService } from './consentService'

describe('consentService', () => {
  const h = createHarness()

  it('fetches the public legal configuration', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue({ configured: true })

    await consentService.getConfiguration()

    expect(getMock).toHaveBeenCalledWith('consent/config')
  })

  it('fetches the consent status', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue({ pending: false })

    await consentService.getStatus()

    expect(getMock).toHaveBeenCalledWith('consent/status')
  })

  it('records the consents', async () => {
    const postMock = h.mock(http, 'post').mockResolvedValue({ pending: false, accepted_at: '2026-01-01T00:00:00Z' })

    await consentService.accept({ terms: true, privacy: true })

    expect(postMock).toHaveBeenCalledWith('consent/accept', { terms: true, privacy: true })
  })

  it('fetches the legal settings', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue({})

    await consentService.getLegalSettings()

    expect(getMock).toHaveBeenCalledWith('settings/legal')
  })

  it('updates the legal settings', async () => {
    const putMock = h.mock(http, 'put').mockResolvedValue({})
    const settings: LegalSettings = {
      terms_url: 'https://example.com/terms',
      privacy_url: 'https://example.com/privacy',
      terms_text: null,
      privacy_text: null,
      version: '1',
    }

    await consentService.updateLegalSettings(settings)

    expect(putMock).toHaveBeenCalledWith('settings/legal', settings)
  })

  it('builds the acceptances query string', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue({ data: [] })

    await consentService.getAcceptances({ email: 'user@koel.test', page: 2, per_page: 20 })

    expect(getMock).toHaveBeenCalledWith('settings/legal/acceptances?email=user%40koel.test&page=2&per_page=20')
  })

  it('omits empty acceptances params', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue({ data: [] })

    await consentService.getAcceptances({ email: '', page: 1 })

    expect(getMock).toHaveBeenCalledWith('settings/legal/acceptances?page=1')
  })
})
