import { describe, expect, it } from 'vite-plus/test'
import { deepMerge } from './deepMerge'

describe('deepMerge', () => {
  it('keeps sibling keys under the same group', () => {
    expect(deepMerge({ screen: { title: 'Title' } }, { screen: { subtitle: 'Subtitle' } })).toEqual({
      screen: { title: 'Title', subtitle: 'Subtitle' },
    })
  })

  it('lets the source win on conflicting keys', () => {
    expect(deepMerge({ screen: { title: 'Title' } }, { screen: { title: 'Override' } })).toEqual({
      screen: { title: 'Override' },
    })
  })

  it('replaces arrays instead of concatenating them', () => {
    expect(deepMerge({ locales: ['en', 'es'] }, { locales: ['es'] })).toEqual({ locales: ['es'] })
  })

  it('leaves the target untouched', () => {
    const target = { screen: { title: 'Title' } }

    deepMerge(target, { screen: { subtitle: 'Subtitle' } })

    expect(target).toEqual({ screen: { title: 'Title' } })
  })
})
