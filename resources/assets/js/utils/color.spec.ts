import { describe, expect, it } from 'vite-plus/test'
import type { Rgb } from './color'
import { accessibleHighlightColor, contrastRatio, cssColorToRgb, pickReadableTextColor } from './color'

describe('contrastRatio', () => {
  it('rates black on white at the maximum ratio', () => {
    expect(contrastRatio([0, 0, 0], [255, 255, 255])).toBeCloseTo(21, 5)
  })

  it('returns 1 for identical colors', () => {
    expect(contrastRatio([241, 102, 27], [241, 102, 27])).toBe(1)
  })

  it('rates the default orange on white below AA for normal text', () => {
    expect(contrastRatio([241, 102, 27], [255, 255, 255])).toBeCloseTo(3.15, 2)
  })
})

describe('pickReadableTextColor', () => {
  it.each([
    ['#f1661b', '#111111'],
    ['#000000', '#ffffff'],
    ['#7a78dd', '#111111'],
    ['#f9d423', '#111111'],
    ['#ffffff', '#111111'],
    ['rgba(240, 240, 240, 0.5)', '#111111'],
  ])('picks readable text on %s', (background, expected) => {
    expect(pickReadableTextColor(background)).toBe(expected)
  })

  it.each(['#000000', '#111111', '#f1661b', '#7a78dd', '#f9d423', '#ffffff'])(
    'keeps AA contrast for the text it picks on %s',
    background => {
      const backgroundColor = cssColorToRgb(background) as Rgb
      const textColor = cssColorToRgb(pickReadableTextColor(background)) as Rgb

      expect(contrastRatio(textColor, backgroundColor)).toBeGreaterThanOrEqual(4.5)
    },
  )

  it('falls back to light text for an unparseable input', () => {
    expect(pickReadableTextColor('not-a-color')).toBe('#ffffff')
  })
})

describe('accessibleHighlightColor', () => {
  it.each([
    ['#f1661b', '#ffffff'],
    ['#f1661b', '#111111'],
    ['#0f766e', '#ffffff'],
    ['#0f766e', '#111111'],
  ])('keeps the accent %s at AA contrast on %s', (accent, background) => {
    const accessibleAccent = accessibleHighlightColor(accent, background)
    const accessibleAccentRgb = cssColorToRgb(accessibleAccent) as Rgb
    const textRgb = cssColorToRgb(pickReadableTextColor(accessibleAccent)) as Rgb

    expect(contrastRatio(accessibleAccentRgb, cssColorToRgb(background) as Rgb)).toBeGreaterThanOrEqual(4.5)
    expect(contrastRatio(textRgb, accessibleAccentRgb)).toBeGreaterThanOrEqual(4.5)
  })

  it('leaves an accent that already passes untouched', () => {
    expect(accessibleHighlightColor('#f1661b', '#111111')).toBe('#f1661b')
    expect(accessibleHighlightColor('#0f766e', '#ffffff')).toBe('#0f766e')
  })

  it('derives a lighter variant of a dark accent on a dark background', () => {
    expect(accessibleHighlightColor('#0f766e', '#111111')).not.toBe('#0f766e')
  })

  it('falls back to the given accent when a color cannot be parsed', () => {
    expect(accessibleHighlightColor('not-a-color', '#ffffff')).toBe('not-a-color')
    expect(accessibleHighlightColor('#f1661b', 'not-a-color')).toBe('#f1661b')
  })
})

describe('cssColorToRgb', () => {
  it.each([
    ['#0a141e', [10, 20, 30]],
    ['rgb(10, 20, 30)', [10, 20, 30]],
    ['hsl(0, 100%, 50%)', [255, 0, 0]],
  ])('reads the channels of %s', (color, channels) => {
    expect(cssColorToRgb(color)).toEqual(channels)
  })
})
