import { defineComponent } from 'vue'
import { screen } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { addToHookSlot, removeFilter } from '@/hooks'
import { authService } from '@/services/authService'
import Component from './ResetPasswordForm.vue'

describe('resetPasswordForm.vue', () => {
  const h = createHarness()

  it('resets password', async () => {
    const resetMock = h.mock(authService, 'resetPassword').mockResolvedValue(null)
    const loginMock = h.mock(authService, 'login').mockResolvedValue(null)

    h.visit('/reset-password/Zm9vQGJhci5jb218bXktdG9rZW4=').render(Component)

    await h.type(screen.getByPlaceholderText('New password', { exact: false }), 'new-password')
    await h.user.click(screen.getByRole('button', { name: /Save/i }))

    expect(resetMock).toHaveBeenCalledWith('foo@bar.com', 'new-password', 'my-token')
    expect(loginMock).toHaveBeenCalledWith('foo@bar.com', 'new-password')
  })

  it('renders a login banner above the reset form', async () => {
    const handle = addToHookSlot(
      'login.banner',
      defineComponent({ template: '<div data-testid="reset-password-banner" />' }),
    )

    const { container } = h.visit('/reset-password/Zm9vQGJhci5jb218bXktdG9rZW4=').render(Component)

    const banner = await screen.findByTestId('reset-password-banner')
    const card = screen.getByRole('button', { name: /Save/i }).closest('form')

    expect(container.firstElementChild?.contains(banner)).toBe(true)
    expect(card?.previousElementSibling).toBe(banner)

    removeFilter(handle)
  })

  it('renders the logo above the form when no banner is registered', () => {
    h.visit('/reset-password/Zm9vQGJhci5jb218bXktdG9rZW4=').render(Component)

    const logo = screen.getByAltText('Logo')

    expect(logo.nextElementSibling?.tagName).toBe('FORM')
  })
})
