import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { getNativelyPlayableLosslessFormats } from './supports'

describe('getNativelyPlayableLosslessFormats', () => {
  const h = createHarness()

  it('does not treat an ambiguous "maybe" as native support', () => {
    h.mock(HTMLMediaElement.prototype, 'canPlayType').mockImplementation((type: string) =>
      type === 'audio/flac' ? 'maybe' : '',
    )

    expect(getNativelyPlayableLosslessFormats()).toEqual([])
  })

  it('treats a confident "probably" as native support', () => {
    h.mock(HTMLMediaElement.prototype, 'canPlayType').mockReturnValue('probably')

    expect(getNativelyPlayableLosslessFormats()).toEqual(['flac', 'alac', 'wav', 'aiff'])
  })
})
