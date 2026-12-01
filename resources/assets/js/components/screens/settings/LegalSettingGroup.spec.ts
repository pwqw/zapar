import { describe, expect, it } from 'vite-plus/test'
import { HTTPError } from 'ky'
import { screen, waitFor } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import { consentService } from '@/services/consentService'
import Component from './LegalSettingGroup.vue'

const legalSettings: LegalSettings = {
  terms_url: 'https://old.test/terms',
  privacy_url: 'https://old.test/privacy',
  terms_text: 'Old terms',
  privacy_text: null,
  version: '1',
}

const effective: ConsentConfiguration = {
  configured: true,
  version: '1',
  fingerprint: 'fingerprint',
  links: {
    terms: { url: 'https://old.test/terms', state: 'ok' },
    privacy: { url: 'https://old.test/privacy', state: 'ok' },
  },
  texts: { terms: 'Old terms', privacy: null },
}

const settingsResponse: LegalSettingsResponse = {
  settings: legalSettings,
  effective,
  configured: true,
}

const createHttpError = (status: number, data: unknown) => {
  const response = new Response(JSON.stringify(data), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })

  const error = new HTTPError(response, new Request('http://test/api/settings/legal'), {} as any)
  error.data = data as any

  return error
}

describe('legalSettingGroup.vue', () => {
  const h = createHarness()

  it('loads the stored settings and saves all five keys', async () => {
    h.mock(consentService, 'getLegalSettings').mockResolvedValue(settingsResponse)
    const updateMock = h.mock(consentService, 'updateLegalSettings').mockResolvedValue(settingsResponse)

    h.render(Component)

    const termsInput = await screen.findByRole('textbox', { name: 'Terms of service URL' })
    await h.type(termsInput, 'https://new.test/terms')
    await h.type(screen.getByRole('textbox', { name: 'Version' }), '2')

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(updateMock).toHaveBeenCalledWith({
        terms_url: 'https://new.test/terms',
        privacy_url: 'https://old.test/privacy',
        terms_text: 'Old terms',
        privacy_text: null,
        version: '2',
      }),
    )
  })

  it('shows a validation error next to the link field without losing the input', async () => {
    h.mock(consentService, 'getLegalSettings').mockResolvedValue(settingsResponse)
    h.mock(consentService, 'updateLegalSettings').mockRejectedValue(
      createHttpError(422, {
        message: 'The given data was invalid.',
        errors: { terms_url: ['This link uses an unsupported scheme. Use http or https.'] },
      }),
    )

    h.render(Component)

    const termsInput = await screen.findByRole('textbox', { name: 'Terms of service URL' })
    await h.type(termsInput, 'javascript:alert(1)')

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await screen.findByText('This link uses an unsupported scheme. Use http or https.')
    expect((termsInput as HTMLInputElement).value).toBe('javascript:alert(1)')
  })

  it('shows a load error with a retry action', async () => {
    h.mock(consentService, 'getLegalSettings').mockRejectedValue(new Error('offline'))

    h.render(Component)

    await screen.findByText('Could not load the legal settings.')
    screen.getByRole('button', { name: 'Retry' })
  })
})
