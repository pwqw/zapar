import { screen, waitFor } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { HTTPError } from 'ky'
import { createHarness } from '@/__tests__/TestHarness'
import { http } from '@/services/http'
import type { BrandingIdentity, BrandingIdentityPayload } from '@/features/branding/types'
import Component from './BrandingSettingGroup.vue'

const toaster = vi.hoisted(() => ({
  toastSuccess: vi.fn(),
  toastError: vi.fn(),
  toastInfo: vi.fn(),
  toastWarning: vi.fn(),
  toastLoading: vi.fn(),
  toastPromise: vi.fn(),
  updateToast: vi.fn(),
  dismissToast: vi.fn(),
}))

vi.mock('@/composables/useMessageToaster', () => ({
  useMessageToaster: () => toaster,
}))

const identity: BrandingIdentity = {
  name: 'Koel',
  description: 'A personal music server',
  logo: 'http://test/branding/logo.png',
  cover: 'http://test/branding/cover.png',
  favicon: 'http://test/branding/favicon.ico',
  favicon_type: 'image/x-icon',
  share_image: 'http://test/branding/share.png',
  accent_color: '#0f766e',
  has_custom: { logo: true, cover: true, favicon: true, share_image: true },
}

const createHttpError = (status: number, data: unknown) => {
  const response = new Response(JSON.stringify(data), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })

  const error = new HTTPError(response, new Request('http://test/api/settings/branding-identity'), {} as any)
  error.data = data as any

  return error
}

describe('brandingSettingGroup.vue', () => {
  const h = createHarness({
    beforeEach: () => {
      Object.values(toaster).forEach(mock => mock.mockClear())
    },
  })

  it('renders every branding field with an accessible label', async () => {
    h.mock(http, 'get').mockResolvedValue(identity)

    h.render(Component)

    await screen.findByRole('textbox', { name: 'App name' })
    screen.getByRole('textbox', { name: 'Description' })
    screen.getByRole('textbox', { name: 'Accent color' })
    screen.getByLabelText('Change App logo')
    screen.getByLabelText('Change Cover image')
    screen.getByLabelText('Change Favicon')
    screen.getByLabelText('Change Share image')
  })

  it('loads the current identity and preloads the form', async () => {
    const getMock = h.mock(http, 'get').mockResolvedValue(identity)

    h.render(Component)

    const name = await screen.findByRole('textbox', { name: 'App name' })

    expect(getMock).toHaveBeenCalledWith('settings/branding-identity')
    expect((name as HTMLInputElement).value).toBe('Koel')
    expect((screen.getByRole('textbox', { name: 'Description' }) as HTMLTextAreaElement).value).toBe(
      'A personal music server',
    )
    expect((screen.getByRole('textbox', { name: 'Accent color' }) as HTMLInputElement).value).toBe('#0f766e')
  })

  it('sends null when a custom image is reset', async () => {
    h.mock(http, 'get').mockResolvedValue(identity)
    const putMock = h.mock(http, 'put').mockResolvedValue(identity)

    h.render(Component)

    await screen.findByRole('textbox', { name: 'App name' })
    await h.user.click(screen.getByTestId('branding-reset-logo'))
    await h.user.click(screen.getByTestId('branding-save'))

    await waitFor(() => expect(putMock).toHaveBeenCalledTimes(1))

    const payload = putMock.mock.calls[0][1] as BrandingIdentityPayload

    expect(payload.logo).toBeNull()
    expect(payload).not.toHaveProperty('cover')
    expect(payload).not.toHaveProperty('favicon')
    expect(payload).not.toHaveProperty('share_image')
  })

  it('shows the server validation errors next to their fields', async () => {
    h.mock(http, 'get').mockResolvedValue(identity)
    h.mock(http, 'put').mockRejectedValue(
      createHttpError(422, {
        message: 'The given data was invalid.',
        errors: {
          logo: ['The logo is too large.'],
          name: ['The name is already taken.'],
        },
      }),
    )

    h.render(Component)

    const name = await screen.findByRole('textbox', { name: 'App name' })
    await h.type(name, 'My Koel')
    await h.user.click(screen.getByTestId('branding-save'))

    await screen.findByText('The logo is too large.')
    screen.getByText('The name is already taken.')
    screen.getByTestId('branding-error-logo')
    expect((name as HTMLInputElement).value).toBe('My Koel')
    expect(name.getAttribute('aria-invalid')).toBe('true')
  })

  it('shows the reload prompt after a successful save and keeps the changes when asked later', async () => {
    h.mock(http, 'get').mockResolvedValue(identity)
    h.mock(http, 'put').mockResolvedValue(identity)

    h.render(Component)

    await screen.findByRole('textbox', { name: 'App name' })
    await h.user.click(screen.getByTestId('branding-save'))

    await waitFor(() => expect(toaster.toastSuccess).toHaveBeenCalledWith('Settings saved.'))

    const dialog = screen.getByTestId('branding-reload-prompt') as HTMLDialogElement

    await waitFor(() => expect(dialog.open).toBe(true))
    screen.getByText('Settings saved. Reload to apply the changes?')
    screen.getByRole('button', { name: 'Reload' })
    screen.getByRole('button', { name: 'Later' })

    await h.user.click(screen.getByTestId('branding-reload-later'))

    await waitFor(() => expect(dialog.open).toBe(false))
  })

  it('does not submit twice while the first save is pending', async () => {
    h.mock(http, 'get').mockResolvedValue(identity)
    const putMock = h.mock(http, 'put').mockReturnValue(new Promise(() => {}))

    h.render(Component)

    await screen.findByRole('textbox', { name: 'App name' })

    const save = screen.getByTestId('branding-save')

    await h.user.click(save)
    await h.user.click(save)

    await waitFor(() => expect(putMock).toHaveBeenCalledTimes(1))
  })
})
