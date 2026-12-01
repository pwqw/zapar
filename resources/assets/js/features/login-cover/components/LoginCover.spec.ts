import { screen } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import LoginCover from './LoginCover.vue'

describe('loginCover.vue', () => {
  const h = createHarness()

  it('renders the brand name and description from the branding settings', async () => {
    await h.withCustomBranding(
      {
        name: 'Little Bird',
        logo: 'http://localhost/storage/logo.svg',
        cover: '',
        description: 'Music for everyone',
      },
      () => {
        h.render(LoginCover)
      },
    )

    expect(screen.getByRole('heading', { name: 'Little Bird' })).toBeTruthy()
    expect(screen.getByText('Music for everyone')).toBeTruthy()
  })

  it('falls back to the tagline when no custom branding is set', () => {
    h.render(LoginCover)

    expect(screen.getByRole('heading', { name: 'Koel' })).toBeTruthy()
    expect(screen.getByText('Music streaming solution that works.')).toBeTruthy()
  })

  it('labels the cover as a region named after the app', () => {
    h.render(LoginCover)

    screen.getByRole('region', { name: 'About Koel' })
  })

  it('no longer renders the brand logo, which now lives above the login card', () => {
    h.render(LoginCover)

    expect(screen.queryByTestId('login-cover-logo')).toBeNull()
    expect(screen.queryByRole('img')).toBeNull()
  })
})
