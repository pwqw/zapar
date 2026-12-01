import { screen } from '@testing-library/vue'
import { beforeAll, describe, expect, it } from 'vite-plus/test'
import { Filter } from '@/config/hooks'
import { applyFilters } from '@/hooks'
import { createHarness } from '@/__tests__/TestHarness'
import Auth from '@/components/auth/Auth.vue'
import LoginCover from '@/features/login-cover/components/LoginCover.vue'
import { register } from '@/features/login-cover/register'

describe('login-cover registration', () => {
  const h = createHarness()

  beforeAll(() => {
    register()
  })

  it('registers the cover in the login side slot', () => {
    expect(applyFilters<unknown[]>(Filter.SLOT, [], 'login.side')).toContain(LoginCover)
  })

  it('composes the cover beside the native login form', async () => {
    h.render(Auth)

    const cover = await screen.findByTestId('login-cover')
    const form = await screen.findByTestId('login-form')

    expect(cover.closest('[data-testid="auth-side-slot"]')).toBeTruthy()
    expect(form.closest('[data-testid="auth-side-slot"]')).toBeNull()

    const wrapper = screen.getByTestId('auth-layout').firstElementChild as HTMLElement

    expect(wrapper.classList.contains('md:flex-row')).toBe(true)
  })
})
