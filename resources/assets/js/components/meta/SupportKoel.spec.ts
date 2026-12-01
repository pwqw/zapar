import { describe, expect, it, vi } from 'vite-plus/test'
import { screen } from '@testing-library/vue'
import { defineComponent } from 'vue'
import { createHarness } from '@/__tests__/TestHarness'
import { addToHookSlot, type HookHandle, removeFilter } from '@/hooks'
import { commonStore } from '@/stores/commonStore'
import { preferenceStore } from '@/stores/preferenceStore'
import { UiRegion, useUiRegions } from '@/composables/useUiRegions'
import { UiSurface } from '@/config/uiSurfaces'
import Component from './SupportKoel.vue'

describe('supportKoel.vue', () => {
  const { claim, release } = useUiRegions()

  let handle: HookHandle | null = null

  const h = createHarness({
    beforeEach: () => {
      vi.useFakeTimers()
      commonStore.state.ui = {}
    },
    afterEach: () => {
      vi.useRealTimers()
      preferenceStore.state.support_bar_no_bugging = false
      commonStore.state.ui = {}
      release(UiRegion.FOOTER_BAR)

      if (handle) {
        removeFilter(handle)
        handle = null
      }
    },
    authenticated: false, // we want to trigger preferenceStore.initialized manually
  })

  const renderComponent = async () => {
    preferenceStore.initialized.value = true
    const rendered = h.render(Component)

    vi.advanceTimersByTime(30 * 60 * 1000)
    await h.tick()

    return rendered
  }

  it('shows after a delay', async () => {
    await renderComponent()

    screen.getByTestId('support-bar')
  })

  it('does not show if user so demands', async () => {
    preferenceStore.state.support_bar_no_bugging = true
    preferenceStore.initialized.value = true
    expect((await renderComponent()).queryByTestId('support-bar')).toBeNull()
  })

  it('does not show for Plus edition', async () => {
    await h.withPlusEdition(async () => {
      expect((await renderComponent()).queryByTestId('support-bar')).toBeNull()
    })
  })

  it('hides', async () => {
    await renderComponent()
    await h.user.click(screen.getByRole('button', { name: 'Hide' }))

    expect(screen.queryByTestId('support-bar')).toBeNull()
  })

  it('hides and does not bug again', async () => {
    await renderComponent()
    await h.user.click(screen.getByRole('button', { name: "Don't bug me again" }))

    expect(screen.queryByTestId('support-bar')).toBeNull()
    expect(preferenceStore.state.support_bar_no_bugging).toBe(true)
  })

  it('does not show when the sponsorship bar surface is hidden', async () => {
    commonStore.state.ui[UiSurface.PLUS_SPONSORSHIP_BAR] = false

    const { container, queryByTestId } = await renderComponent()

    expect(container.firstElementChild).toBeNull()
    expect(queryByTestId('support-bar')).toBeNull()
  })

  it('hides when the sponsorship bar surface is turned off after showing', async () => {
    await renderComponent()

    screen.getByTestId('support-bar')

    commonStore.state.ui[UiSurface.PLUS_SPONSORSHIP_BAR] = false
    await h.tick()

    expect(screen.queryByTestId('support-bar')).toBeNull()
  })

  it('hands the footer bar over to a registered slot when the region is claimed', async () => {
    handle = addToHookSlot('footer.bar', defineComponent({ template: '<div data-testid="footer-bar-banner" />' }))
    claim(UiRegion.FOOTER_BAR)

    await renderComponent()

    screen.getByTestId('footer-bar-banner')
    expect(screen.queryByTestId('support-bar')).toBeNull()
  })

  it('renders nothing when the region is claimed but no slot component is registered', async () => {
    claim(UiRegion.FOOTER_BAR)

    const { container } = await renderComponent()

    expect(container.firstElementChild).toBeNull()
    expect(screen.queryByTestId('support-bar')).toBeNull()
  })
})
