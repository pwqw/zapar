import { beforeEach, describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { commonStore } from '@/stores/commonStore'
import { applyUiFlags } from './applyUiFlags'

describe('applyUiFlags', () => {
  createHarness()

  beforeEach(() => {
    commonStore.state.ui = { plus_upgrade: true, own_surface: true }
  })

  it('writes the returned surfaces and preserves the ones it does not mention', () => {
    applyUiFlags({ plus_upgrade: false, plus_support: false })

    expect(commonStore.state.ui).toEqual({ plus_upgrade: false, own_surface: true, plus_support: false })
  })
})
