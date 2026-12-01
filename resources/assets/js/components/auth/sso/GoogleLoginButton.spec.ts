import { describe, expect, it, vi } from 'vite-plus/test'
import { screen } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import Component from './GoogleLoginButton.vue'

const navigateToMock = vi.fn()

vi.mock('@/utils/helpers', async importOriginal => ({
  ...(await importOriginal<typeof import('@/utils/helpers')>()),
  navigateTo: (...args: any[]) => navigateToMock(...args),
}))

describe('googleLoginButton.vue', () => {
  const h = createHarness()

  const renderButton = () => h.render(Component).getByRole('button', { name: 'Login with Google' })

  it('renders the full-width highlight button with a decorative logo', () => {
    const button = renderButton()

    expect(button.getAttribute('data-variant')).toBe('highlight')
    expect(button.classList.contains('inline-flex')).toBe(true)
    expect(button.classList.contains('w-full')).toBe(true)
    expect(document.querySelector('img')?.getAttribute('aria-hidden')).toBe('true')
  })

  it('navigates to the Google redirect with the current destination', async () => {
    history.replaceState(null, '', '/music?view=grid#/songs')

    const button = renderButton()
    await h.user.click(button)

    expect(navigateToMock).toHaveBeenCalledWith(
      `/auth/google/redirect?redirect_uri=${encodeURIComponent('/music?view=grid#/songs')}`,
    )
  })

  it('shows the busy state and disables the button while navigating', async () => {
    const button = renderButton()
    await h.user.click(button)

    expect(button.getAttribute('aria-busy')).toBe('true')
    expect((button as HTMLButtonElement).disabled).toBe(true)
    expect(screen.getByText('Connecting to Google…')).toBeTruthy()

    await h.user.click(button)
    expect(navigateToMock).toHaveBeenCalledOnce()
  })
})
