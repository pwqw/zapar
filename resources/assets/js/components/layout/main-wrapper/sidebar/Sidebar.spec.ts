import { afterEach, describe, expect, it, vi } from 'vite-plus/test'
import { fireEvent, screen } from '@testing-library/vue'
import { defineComponent } from 'vue'
import { createHarness } from '@/__tests__/TestHarness'
import { addToHookSlot, type HookHandle, removeFilter } from '@/hooks'
import { commonStore } from '@/stores/commonStore'
import { UiSurface } from '@/config/uiSurfaces'
import Component from './Sidebar.vue'

const standardItems = ['All Songs', 'Albums', 'Artists', 'Genres', 'Favorites', 'Recently Played']

const adminItems = [...standardItems, 'Upload', 'Settings']

describe('sidebar.vue', () => {
  const h = createHarness()

  it('shows the standard items', () => {
    h.actingAsUser().render(Component)
    standardItems.forEach(label => screen.getByText(label))
  })

  it('shows administrative items', () => {
    h.actingAsAdmin().render(Component)
    adminItems.forEach(label => screen.getByText(label))
  })
})

describe('sidebar.vue commercial surfaces', () => {
  let handle: HookHandle | null = null

  const h = createHarness({
    beforeEach: () => {
      commonStore.state.ui = {}
      commonStore.state.koel_plus.active = false
    },
    afterEach: () => {
      commonStore.state.ui = {}

      if (handle) {
        removeFilter(handle)
        handle = null
      }
    },
  })

  it('shows the upgrade button by default', () => {
    h.actingAsAdmin().render(Component)

    screen.getByText('Upgrade to Plus')
  })

  it('hides the footer section and the upgrade button when the upgrade surface is hidden', () => {
    commonStore.state.ui[UiSurface.PLUS_UPGRADE] = false

    const { container } = h.actingAsAdmin().render(Component)

    expect(container.querySelector('.p-6.flex-1')).toBeNull()
    expect(screen.queryByText('Upgrade to Plus')).toBeNull()
    expect(screen.queryByRole('button', { name: 'Upgrade to Plus' })).toBeNull()
  })

  it('keeps registered footer items when the upgrade surface is hidden', () => {
    commonStore.state.ui[UiSurface.PLUS_UPGRADE] = false

    handle = addToHookSlot('sidebar.footer', defineComponent({ template: '<div data-testid="sidebar-footer-item" />' }))

    const { container } = h.actingAsAdmin().render(Component)
    const footerSection = container.querySelector('.p-6.flex-1')

    expect(footerSection).not.toBeNull()
    expect(footerSection?.querySelector('[data-testid="sidebar-footer-item"]')).not.toBeNull()
    expect(screen.queryByText('Upgrade to Plus')).toBeNull()
    expect(screen.queryByRole('button', { name: 'Upgrade to Plus' })).toBeNull()
  })
})

describe('sidebar.vue temporary expand on hover', () => {
  const h = createHarness({
    beforeEach: () => {
      vi.useFakeTimers()
      localStorage.clear()
    },
  })

  afterEach(() => vi.useRealTimers())

  const nav = () => screen.getByRole('navigation')

  const renderCollapsed = async () => {
    const rendered = h.render(Component)
    await fireEvent.click(rendered.container.querySelector('.btn-toggle input[type="checkbox"]')!)

    return rendered
  }

  const hoverInUntilExpanded = async () => {
    await fireEvent.mouseEnter(nav())
    vi.advanceTimersByTime(500)
    await h.tick()
  }

  it('peeks open after hovering past the expand delay', async () => {
    await renderCollapsed()
    expect(nav().classList.contains('tmp-showing')).toBe(false)

    await hoverInUntilExpanded()

    expect(nav().classList.contains('tmp-showing')).toBe(true)
  })

  it('does not collapse the moment the cursor leaves', async () => {
    await renderCollapsed()
    await hoverInUntilExpanded()

    await fireEvent.mouseLeave(nav(), { relatedTarget: document.body })
    vi.advanceTimersByTime(200)
    await h.tick()

    expect(nav().classList.contains('tmp-showing')).toBe(true)
  })

  it('stays open when the cursor returns within the grace period', async () => {
    await renderCollapsed()
    await hoverInUntilExpanded()

    await fireEvent.mouseLeave(nav(), { relatedTarget: document.body })
    vi.advanceTimersByTime(200)
    await fireEvent.mouseEnter(nav())
    vi.advanceTimersByTime(1000)
    await h.tick()

    expect(nav().classList.contains('tmp-showing')).toBe(true)
  })

  it('collapses once the grace period elapses', async () => {
    await renderCollapsed()
    await hoverInUntilExpanded()

    await fireEvent.mouseLeave(nav(), { relatedTarget: document.body })
    vi.advanceTimersByTime(500)
    await h.tick()

    expect(nav().classList.contains('tmp-showing')).toBe(false)
  })
})
