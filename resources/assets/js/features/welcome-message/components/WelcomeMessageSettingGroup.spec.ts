import { screen, waitFor } from '@testing-library/vue'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test'
import { HTTPError } from 'ky'
import { createHarness } from '@/__tests__/TestHarness'
import { welcomeMessageService } from '@/features/welcome-message/services/welcomeMessageService'
import type { WelcomeMessagePayload } from '@/features/welcome-message/types'
import Component from './WelcomeMessageSettingGroup.vue'

const storedPayload: WelcomeMessagePayload = {
  body: 'Hola {soporte}',
  variables: [{ name: 'soporte', url: 'https://help.test' }],
}

const createHttpError = (status: number, data: unknown) => {
  const response = new Response(JSON.stringify(data), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })

  const error = new HTTPError(response, new Request('http://test/api/settings/welcome-message'), {} as any)
  error.data = data as any

  return error
}

const mockManageSettings = vi.fn()

vi.mock('@/composables/usePolicies', () => ({
  usePolicies: () => ({
    currentUserCan: {
      manageSettings: mockManageSettings,
    },
  }),
}))

describe('welcomeMessageSettingGroup.vue', () => {
  const h = createHarness()

  it('loads the stored message and saves the edited variables', async () => {
    h.mock(welcomeMessageService, 'fetch').mockResolvedValue(storedPayload)
    const saveMock = h.mock(welcomeMessageService, 'save').mockResolvedValue(storedPayload)

    h.render(Component)

    const body = await screen.findByRole('textbox', { name: 'Welcome Message' })

    expect((body as HTMLTextAreaElement).value).toBe('Hola {soporte}')
    expect((screen.getByRole('textbox', { name: 'Variable name' }) as HTMLInputElement).value).toBe('soporte')

    await h.user.click(screen.getByRole('button', { name: 'Add Variable' }))

    const nameInputs = screen.getAllByRole('textbox', { name: 'Variable name' })
    await h.type(nameInputs[1], 'terminos')

    const urlInputs = screen.getAllByRole('textbox', { name: 'URL' })
    await h.type(urlInputs[1], '/terms')

    await h.user.click(screen.getByRole('button', { name: 'Remove variable soporte' }))
    await h.type(body, 'Hola {{terminos}')
    expect((body as HTMLTextAreaElement).value).toBe('Hola {terminos}')

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(saveMock).toHaveBeenCalledWith({
        body: 'Hola {terminos}',
        variables: [{ name: 'terminos', url: '/terms' }],
      }),
    )
  })

  it('shows a validation error next to the url field without losing the input', async () => {
    h.mock(welcomeMessageService, 'fetch').mockResolvedValue(storedPayload)
    h.mock(welcomeMessageService, 'save').mockRejectedValue(
      createHttpError(422, {
        message: 'The given data was invalid.',
        errors: { 'variables.0.url': ['This link uses an unsupported scheme. Use http or https.'] },
      }),
    )

    h.render(Component)

    const urlInput = await screen.findByRole('textbox', { name: 'URL' })
    await h.type(urlInput, 'javascript:alert(1)')

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    const errorMessage = await screen.findByText('This link uses an unsupported scheme. Use http or https.')

    expect((urlInput as HTMLInputElement).value).toBe('javascript:alert(1)')
    expect(urlInput.getAttribute('aria-invalid')).toBe('true')
    expect(document.getElementById(urlInput.getAttribute('aria-describedby') ?? '')).toBe(errorMessage)
  })

  it('exposes every control through its accessible name', async () => {
    h.mock(welcomeMessageService, 'fetch').mockResolvedValue(storedPayload)

    h.render(Component)

    await screen.findByRole('textbox', { name: 'Welcome Message' })
    screen.getByRole('textbox', { name: 'Variable name' })
    screen.getByRole('textbox', { name: 'URL' })
    screen.getByRole('button', { name: 'Add Variable' })
    screen.getByRole('button', { name: 'Remove variable soporte' })
    screen.getByRole('button', { name: 'Save' })
  })
})

describe('welcome-message server settings tab', () => {
  beforeEach(() => {
    vi.resetModules()
  })

  afterEach(() => {
    vi.resetModules()
  })

  const registeredTabIds = async () => {
    const { Filter } = await import('@/config/hooks')
    const { applyFilters } = await import('@/hooks')
    const { register } = await import('../register')

    register()

    return applyFilters<Array<{ id: string }>>(Filter.SERVER_SETTINGS_TABS, []).map(tab => tab.id)
  }

  it('adds the tab when the user can manage settings', async () => {
    mockManageSettings.mockReturnValue(true)

    expect(await registeredTabIds()).toContain('welcome-message')
  })

  it('does not add the tab when the user cannot manage settings', async () => {
    mockManageSettings.mockReturnValue(false)

    expect(await registeredTabIds()).not.toContain('welcome-message')
  })
})
