import { defineComponent, nextTick } from 'vue'
import { describe, expect, it, vi } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import type { Route } from '@/router'
import { useRouter } from './useRouter'

describe('useRouter', () => {
  const h = createHarness()

  const renderComponent = (setup: () => void) => h.render(defineComponent({ setup, render: () => null }))

  it('checks current screen', () => {
    h.visit('/home')

    let isCurrentScreen: ReturnType<typeof useRouter>['isCurrentScreen'] | undefined

    renderComponent(() => {
      isCurrentScreen = useRouter().isCurrentScreen
    })

    expect(isCurrentScreen!('Home')).toBe(true)
    expect(isCurrentScreen!('Queue')).toBe(false)
  })

  it('checks the current route by name', () => {
    h.visit('/radio/stations')

    let isCurrentRoute: ReturnType<typeof useRouter>['isCurrentRoute'] | undefined

    renderComponent(() => {
      isCurrentRoute = useRouter().isCurrentRoute
    })

    expect(isCurrentRoute!('radio-stations.index')).toBe(true)
    expect(isCurrentRoute!('songs.index')).toBe(false)
  })

  it('returns false when the active route has no name', () => {
    h.router.activateRoute({ path: '/nameless', screen: 'Home' } as Route)

    let isCurrentRoute: ReturnType<typeof useRouter>['isCurrentRoute'] | undefined

    renderComponent(() => {
      isCurrentRoute = useRouter().isCurrentRoute
    })

    expect(isCurrentRoute!('radio-stations.index')).toBe(false)
  })

  it('runs a screen handler only for the mounted component', async () => {
    h.visit('/home')
    await nextTick()

    const handler = vi.fn()

    for (let i = 0; i < 5; i++) {
      renderComponent(() => useRouter().onScreenActivated('Queue', handler)).unmount()
    }

    renderComponent(() => useRouter().onScreenActivated('Queue', handler))

    h.visit('/queue')
    await nextTick()

    expect(handler).toHaveBeenCalledOnce()
  })
})
