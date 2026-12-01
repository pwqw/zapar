import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import { http } from '@/services/http'
import { themeStore } from '@/stores/themeStore'
import { applyAccentColor, loadAndApplyBrandingAccent } from './useBrandingAccent'

describe('useBrandingAccent', () => {
  const h = createHarness({
    beforeEach: () => {
      document.body.style.cssText = ''
      document.body.style.setProperty('--color-bg', '#ffffff')
      themeStore.brandAccentColor = null
    },
    afterEach: () => {
      themeStore.brandAccentColor = null
    },
  })

  it('applies the accent color and a readable foreground color', () => {
    applyAccentColor('#0f766e')

    expect(document.body.style.getPropertyValue('--color-highlight')).toBe('#0f766e')
    expect(document.body.style.getPropertyValue('--color-highlight-fg')).toBe('#ffffff')
  })

  it('does not touch the document when the accent color is null', () => {
    applyAccentColor(null)

    expect(document.body.style.getPropertyValue('--color-highlight')).toBe('')
    expect(document.body.style.getPropertyValue('--color-highlight-fg')).toBe('')
  })

  it('applies the accent color published in the boot payload', () => {
    window.KOEL.branding.accent_color = '#123456'

    loadAndApplyBrandingAccent()

    expect(document.body.style.getPropertyValue('--color-highlight')).toBe('#123456')
  })

  it('does not apply anything when the boot payload has no accent color', () => {
    window.KOEL.branding.accent_color = null

    loadAndApplyBrandingAccent()

    expect(document.body.style.getPropertyValue('--color-highlight')).toBe('')
  })

  it('does not request the branding identity', () => {
    const getMock = h.mock(http, 'get')

    window.KOEL.branding.accent_color = '#123456'

    loadAndApplyBrandingAccent()

    expect(getMock).not.toHaveBeenCalled()
  })

  it('ignores an accent color that is not a hex value', () => {
    window.KOEL.branding.accent_color = 'orange'

    expect(() => loadAndApplyBrandingAccent()).not.toThrow()
    expect(document.body.style.getPropertyValue('--color-highlight')).toBe('')
  })
})
