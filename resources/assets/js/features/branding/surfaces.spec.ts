import { screen } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import AuthFormCard from '@/components/auth/AuthFormCard.vue'
import SidebarBrand from '@/components/layout/main-wrapper/sidebar/SidebarBrand.vue'
import { useBranding } from '@/composables/useBranding'

const customBranding = {
  name: 'Little Bird',
  logo: 'http://localhost/storage/logo.svg',
  cover: 'http://localhost/storage/cover.jpg',
}

describe('branding surfaces', () => {
  const h = createHarness()

  it('renders the body and no logo on the login card', () => {
    h.render(AuthFormCard, {
      slots: {
        methods: '<button data-testid="login-method" type="button">Method</button>',
        default: '<p>Login</p>',
      },
    })

    screen.getByTestId('login-method')
    screen.getByText('Login')
    expect(screen.queryByAltText('Logo')).toBeNull()
  })

  it('renders the custom brand name on the sidebar', async () => {
    await h.withCustomBranding(customBranding, () => {
      h.render(SidebarBrand)

      screen.getByAltText(customBranding.name)
    })
  })

  it('renders the custom logo on the sidebar', async () => {
    await h.withCustomBranding(customBranding, () => {
      h.render(SidebarBrand)

      expect(screen.getByAltText(customBranding.name).getAttribute('src')).toBe(customBranding.logo)
    })
  })

  it('exposes the custom cover', async () => {
    await h.withCustomBranding(customBranding, () => {
      expect(useBranding().cover).toBe(customBranding.cover)
    })
  })

  it('falls back to the Koel bird cover when no cover is set', () => {
    const { cover, koelBirdCover } = useBranding()

    expect(cover).toBe(koelBirdCover)
  })
})
