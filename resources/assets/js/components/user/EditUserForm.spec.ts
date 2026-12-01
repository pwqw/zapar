import { fireEvent, screen, waitFor } from '@testing-library/vue'
import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { userStore } from '@/stores/userStore'
import Component from './EditUserForm.vue'

describe('editUserForm.vue', () => {
  const h = createHarness()

  const renderComponent = (user?: User) => {
    user = user ?? h.factory('user').make()

    const rendered = h.render(Component, {
      props: {
        user,
      },
      global: {
        stubs: {
          RolePicker: h.stub('role-picker', true),
        },
      },
    })

    return {
      ...rendered,
      user,
    }
  }

  it('edits a user', async () => {
    h.actingAsAdmin()
    const updateMock = h.mock(userStore, 'update')

    const { user } = renderComponent()

    await h.type(screen.getByRole('textbox', { name: 'name' }), 'Jane Doe')
    await h.type(screen.getByPlaceholderText('Leave blank for no changes'), 'new-password-duck')
    await fireEvent.update(screen.getByTestId('role-picker'), 'manager')
    await h.user.click(screen.getByRole('button', { name: 'Update' }))

    await waitFor(() => {
      expect(updateMock).toHaveBeenCalledWith(user, {
        name: 'Jane Doe',
        email: user.email,
        role: 'manager',
        password: 'new-password-duck',
        verified: false,
      })
    })
  })

  it('lets an admin change the verified flag', async () => {
    h.actingAsUser(h.factory('user').state('admin').make() as CurrentUser)

    const updateMock = h.mock(userStore, 'update')
    const { user } = renderComponent()

    await h.user.click(screen.getByLabelText('Verified'))
    await h.user.click(screen.getByRole('button', { name: 'Update' }))

    await waitFor(() => {
      expect(updateMock).toHaveBeenCalledWith(
        user,
        expect.objectContaining({
          verified: true,
        }),
      )
    })
  })

  it('hides credentials and the verified flag from non-admins', () => {
    h.actingAsUser(h.factory('user').state('current').make() as CurrentUser)

    renderComponent()

    expect(screen.queryByLabelText('Verified')).toBeNull()
    expect(screen.queryByRole('textbox', { name: 'email' })).toBeNull()
    expect(screen.queryByLabelText('Password')).toBeNull()
  })
})
