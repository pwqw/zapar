import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { UiRegion, useUiRegions } from './useUiRegions'

describe('useUiRegions', () => {
  createHarness()

  it('claims and releases a region', () => {
    const { claim, isClaimed } = useUiRegions()
    const releaseFooterBar = claim(UiRegion.FOOTER_BAR)

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(true)

    releaseFooterBar()

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(false)
  })

  it('keeps a region claimed until every claim is released', () => {
    const { claim, isClaimed } = useUiRegions()
    const releaseFirst = claim(UiRegion.FOOTER_BAR)
    const releaseSecond = claim(UiRegion.FOOTER_BAR)

    releaseFirst()

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(true)

    releaseSecond()

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(false)
  })

  it('releases a claim only once', () => {
    const { claim, isClaimed, release } = useUiRegions()
    const releaseFooterBar = claim(UiRegion.FOOTER_BAR)

    releaseFooterBar()
    releaseFooterBar()
    release(UiRegion.FOOTER_BAR)

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(false)

    const releaseReclaimed = claim(UiRegion.FOOTER_BAR)

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(true)

    releaseReclaimed()
  })

  it('ignores releasing a region nobody claimed', () => {
    const { claim, isClaimed, release } = useUiRegions()

    release(UiRegion.FOOTER_BAR)
    release(UiRegion.FOOTER_BAR)

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(false)

    const releaseFooterBar = claim(UiRegion.FOOTER_BAR)

    expect(isClaimed(UiRegion.FOOTER_BAR)).toBe(true)

    releaseFooterBar()
  })
})
