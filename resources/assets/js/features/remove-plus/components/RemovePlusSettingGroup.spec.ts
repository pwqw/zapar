import { screen, waitFor } from '@testing-library/vue'
import { beforeEach, describe, expect, it } from 'vite-plus/test'
import { HTTPError } from 'ky'
import { createHarness } from '@/__tests__/TestHarness'
import { UiSurface } from '@/config/uiSurfaces'
import { useUiSurfaces } from '@/composables/useUiSurfaces'
import { commonStore } from '@/stores/commonStore'
import { removePlusService } from '@/features/remove-plus/services/removePlusService'
import type { RemovePlusSettingsPayload } from '@/features/remove-plus/types'
import Component from './RemovePlusSettingGroup.vue'

const visibleUi = {
  plus_upgrade: true,
  plus_edition: true,
  plus_attribution: true,
  plus_support: true,
  plus_sponsorship_bar: true,
  plus_release_notice: true,
}

const storedPayload: RemovePlusSettingsPayload = {
  remove_plus: false,
  hide_plus_prompts: false,
  hide_attribution: false,
  hide_sponsorship_bar: false,
  ui: visibleUi,
}

const hiddenPayload: RemovePlusSettingsPayload = {
  remove_plus: true,
  hide_plus_prompts: false,
  hide_attribution: false,
  hide_sponsorship_bar: false,
  ui: {
    plus_upgrade: false,
    plus_edition: false,
    plus_attribution: false,
    plus_support: false,
    plus_sponsorship_bar: false,
    plus_release_notice: false,
  },
}

const createHttpError = (status: number) => {
  const response = new Response(JSON.stringify({ message: 'Forbidden' }), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })

  const error = new HTTPError(response, new Request('http://test/api/settings/remove-plus'), {} as any)
  error.data = { message: 'Forbidden' }

  return error
}

const findCheckbox = (name: string) => screen.findByRole<HTMLInputElement>('checkbox', { name })

describe('RemovePlusSettingGroup.vue', () => {
  const h = createHarness()

  beforeEach(() => {
    commonStore.state.ui = {}
  })

  it('renders the four switches with their translated labels', async () => {
    h.mock(removePlusService, 'fetch').mockResolvedValue(storedPayload)

    h.render(Component)

    await findCheckbox('Commercial layer')
    await findCheckbox('Hide Plus prompts')
    await findCheckbox('Hide Koel attribution')
    await findCheckbox('Hide sponsorship bar')

    screen.getByText(/Hide the parts of the interface that sell/)
    screen.getByText('Hides every commercial and attribution surface at once.')

    await waitFor(() => expect(commonStore.state.ui.plus_upgrade).toBe(true))
  })

  it('saves the switches and applies the returned surfaces without a reload', async () => {
    h.mock(removePlusService, 'fetch').mockResolvedValue(storedPayload)
    const saveMock = h.mock(removePlusService, 'save').mockResolvedValue({
      ...storedPayload,
      hide_attribution: true,
      ui: { ...visibleUi, plus_attribution: false, plus_release_notice: false },
    })

    h.render(Component)

    await h.user.click(await findCheckbox('Hide Koel attribution'))
    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(saveMock).toHaveBeenCalledWith({
        remove_plus: false,
        hide_plus_prompts: false,
        hide_attribution: true,
        hide_sponsorship_bar: false,
      }),
    )

    const { isVisible } = useUiSurfaces()

    await waitFor(() => expect(isVisible(UiSurface.PLUS_ATTRIBUTION)).toBe(false))
    expect(isVisible(UiSurface.PLUS_UPGRADE)).toBe(true)
  })

  it('disables the specific switches and forces them on while the master switch is on', async () => {
    h.mock(removePlusService, 'fetch').mockResolvedValue(storedPayload)
    const saveMock = h.mock(removePlusService, 'save').mockResolvedValue(hiddenPayload)

    h.render(Component)

    const master = await findCheckbox('Commercial layer')
    await h.user.click(master)

    await waitFor(() => expect(master.checked).toBe(true))

    for (const name of ['Hide Plus prompts', 'Hide Koel attribution', 'Hide sponsorship bar']) {
      const checkbox = screen.getByRole<HTMLInputElement>('checkbox', { name })
      expect(checkbox.disabled).toBe(true)
      expect(checkbox.checked).toBe(true)
    }

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(saveMock).toHaveBeenCalledWith({
        remove_plus: true,
        hide_plus_prompts: false,
        hide_attribution: false,
        hide_sponsorship_bar: false,
      }),
    )
  })

  it('shows an error and leaves the surfaces untouched when saving fails', async () => {
    h.mock(removePlusService, 'fetch').mockResolvedValue(storedPayload)
    h.mock(removePlusService, 'save').mockRejectedValue(new Error('Network Error'))

    h.render(Component)

    await findCheckbox('Commercial layer')
    const uiBefore = { ...commonStore.state.ui }

    await h.user.click(screen.getByRole('button', { name: 'Save' }))

    await screen.findByText("Couldn't save the commercial layer settings. Try again.")
    expect(commonStore.state.ui).toEqual(uiBefore)
  })

  it('keeps the form disabled when the server answers 403', async () => {
    h.mock(removePlusService, 'fetch').mockRejectedValue(createHttpError(403))

    h.render(Component)

    await screen.findByText('This feature is not available.')
    expect(screen.queryByRole('checkbox')).toBeNull()
    expect(screen.queryByRole('button', { name: 'Save' })).toBeNull()
  })
})
