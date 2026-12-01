import { screen } from '@testing-library/vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { assertOpenModal } from '@/__tests__/assertions'
import { commonStore } from '@/stores/commonStore'
import { UiSurface } from '@/config/uiSurfaces'
import KoelPlusModal from '@/components/koel-plus/KoelPlusModal.vue'

const openModalMock = vi.fn()

vi.mock('@/composables/useModal', () => ({
  useModal: () => ({
    openModal: openModalMock,
  }),
}))

import Component from './BtnUpgradeToPlus.vue'

describe('BtnUpgradeToPlus', () => {
  const h = createHarness({
    beforeEach: () => {
      openModalMock.mockClear()
      commonStore.state.ui = {}
    },
    afterEach: () => {
      commonStore.state.ui = {}
    },
  })

  it('opens KoelPlusModal on click', async () => {
    h.render(Component)

    await h.user.click(screen.getByText('Upgrade to Plus'))
    await assertOpenModal(openModalMock, KoelPlusModal)
  })

  it('renders nothing when the upgrade surface is hidden', () => {
    commonStore.state.ui[UiSurface.PLUS_UPGRADE] = false

    const { container } = h.render(Component)

    expect(container.firstElementChild).toBeNull()
    expect(screen.queryByRole('button', { name: 'Upgrade to Plus' })).toBeNull()
  })
})
