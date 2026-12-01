import { beforeEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { commonStore } from '@/stores/commonStore'
import { UiSurface } from '@/config/uiSurfaces'
import { useUiSurfaces } from './useUiSurfaces'

describe('useUiSurfaces', () => {
  createHarness()

  beforeEach(() => {
    commonStore.state.ui = {}
  })

  it('shows every surface by default', () => {
    const { isVisible } = useUiSurfaces()

    expect(isVisible(UiSurface.PLUS_UPGRADE)).toBe(true)
  })

  it('hides a surface the store marks as not visible', () => {
    commonStore.state.ui[UiSurface.PLUS_UPGRADE] = false

    const { isVisible } = useUiSurfaces()

    expect(isVisible(UiSurface.PLUS_UPGRADE)).toBe(false)
  })

  it('reflects store changes after the composable is created', () => {
    const { isVisible } = useUiSurfaces()

    expect(isVisible(UiSurface.PLUS_SUPPORT)).toBe(true)

    commonStore.state.ui[UiSurface.PLUS_SUPPORT] = false

    expect(isVisible(UiSurface.PLUS_SUPPORT)).toBe(false)
  })
})
