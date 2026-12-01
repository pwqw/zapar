import { describe, expect, it, vi } from 'vite-plus/test'
import { screen } from '@testing-library/vue'
import { createHarness } from '@/__tests__/TestHarness'
import { assertOpenModal } from '@/__tests__/assertions'
import factory from '@/__tests__/factory'
import { http } from '@/services/http'
import Btn from '@/components/ui/form/Btn.vue'
import BtnGroup from '@/components/ui/form/BtnGroup.vue'
import AddUserForm from '@/components/user/AddUserForm.vue'
import InviteUserForm from '@/components/user/InviteUserForm.vue'

const openModalMock = vi.fn()

vi.mock('@/composables/useModal', () => ({
  useModal: () => ({
    openModal: openModalMock,
  }),
}))

import Component from './UsersSettingGroup.vue'

describe('usersSettingGroup.vue', () => {
  const h = createHarness({
    beforeEach: () => {
      openModalMock.mockClear()
      Element.prototype.scrollTo = vi.fn()
      h.actingAsAdmin()
    },
  })

  const renderComponent = async (users?: User[]) => {
    if (users === undefined) {
      users = h.factory('user').make(6)
    }

    const fetchMock = h.mock(http, 'get').mockResolvedValue(users)

    h.render(Component, {
      global: {
        stubs: {
          Btn,
          BtnGroup,
          UserCard: h.stub('user-card'),
        },
      },
    })

    expect(fetchMock).toHaveBeenCalledWith('users')

    await h.tick(2)
  }

  it('displays a list of users without filters when nobody is invited', async () => {
    await renderComponent()

    expect(screen.getAllByTestId('user-card')).toHaveLength(6)
    expect(screen.queryByRole('radiogroup')).toBeNull()
  })

  it('explains the empty list to an admin', async () => {
    await renderComponent([])

    expect(screen.getByTestId('users-empty-state').textContent?.trim()).toBe(
      'No accounts yet. Add a user or send an invitation.',
    )
  })

  it('explains the scoped list to a non-admin', async () => {
    h.actingAsUser(h.factory('user').state('current').make() as CurrentUser)
    await renderComponent([])

    expect(screen.getByTestId('users-empty-state').textContent?.trim()).toBe(
      'You only see the accounts you invited. Add a user or send an invitation.',
    )
  })

  it('filters between users and invited prospects', async () => {
    const users = [...factory('user').state('prospect').make(2), ...h.factory('user').make(3)]
    await renderComponent(users)

    expect(screen.getAllByTestId('user-card')).toHaveLength(3)
    expect(screen.getByTestId('user-filter-count-invited').textContent?.trim()).toBe('2')

    await h.user.click(screen.getByTestId('user-filter-invited'))

    expect(screen.getAllByTestId('user-card')).toHaveLength(2)
  })

  it('triggers create user modal', async () => {
    await renderComponent()

    await h.user.click(screen.getByRole('button', { name: 'Add' }))

    await assertOpenModal(openModalMock, AddUserForm)
  })

  it('triggers invite user modal', async () => {
    await renderComponent()

    await h.user.click(screen.getByRole('button', { name: 'Invite' }))

    await assertOpenModal(openModalMock, InviteUserForm)
  })
})
