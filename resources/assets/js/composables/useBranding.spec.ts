import { describe, expect, it } from 'vite-plus/test'
import { createHarness } from '@/__tests__/TestHarness'
import koelFavicon from '@/../img/favicon.ico'
import koelIcon from '@/../img/icon.png'
import { useBranding } from './useBranding'

describe('useBranding', () => {
  const h = createHarness()

  it('falls back to default logo when none set', () => {
    const originalLogo = window.KOEL.branding.logo
    window.KOEL.branding.logo = ''

    const { logo, koelBirdLogo, isKoelBirdLogo } = useBranding()
    expect(logo).toBe(koelBirdLogo)
    expect(isKoelBirdLogo(logo)).toBe(true)

    window.KOEL.branding.logo = originalLogo
  })

  it('falls back to default cover when none set', () => {
    const originalCover = window.KOEL.branding.cover
    window.KOEL.branding.cover = ''

    const { cover, koelBirdCover, isKoelBirdCover } = useBranding()
    expect(cover).toBe(koelBirdCover)
    expect(isKoelBirdCover(cover)).toBe(true)

    window.KOEL.branding.cover = originalCover
  })

  it('falls back to the default favicon, icon and tagline when no branding is set', () => {
    const { favicon, shareImage, description, accentColor } = useBranding()

    expect(favicon).toBe(koelFavicon)
    expect(shareImage).toBe(koelIcon)
    expect(description).toBe('Music streaming solution that works.')
    expect(accentColor).toBeNull()
  })

  it('falls back to the logo for the favicon and share image when only a logo is set', () => {
    const originalLogo = window.KOEL.branding.logo
    window.KOEL.branding.logo = 'https://example.com/custom-logo.png'

    const { favicon, shareImage } = useBranding()
    expect(favicon).toBe('https://example.com/custom-logo.png')
    expect(shareImage).toBe('https://example.com/custom-logo.png')

    window.KOEL.branding.logo = originalLogo
  })

  it('exposes the custom favicon, description, share image and accent color', async () => {
    await h.withCustomBranding(
      {
        name: 'Acme Music',
        logo: 'https://example.com/logo.png',
        cover: 'https://example.com/cover.jpg',
        favicon: 'https://example.com/favicon.ico',
        description: 'All the music you need',
        share_image: 'https://example.com/share.png',
        accent_color: '#0f766e',
      },
      () => {
        const { favicon, shareImage, description, accentColor, currentBranding } = useBranding()

        expect(favicon).toBe('https://example.com/favicon.ico')
        expect(shareImage).toBe('https://example.com/share.png')
        expect(description).toBe('All the music you need')
        expect(accentColor).toBe('#0f766e')
        expect(currentBranding).toMatchObject({
          favicon: 'https://example.com/favicon.ico',
          share_image: 'https://example.com/share.png',
          description: 'All the music you need',
          accent_color: '#0f766e',
        })
      },
    )
  })

  it('detects custom branding when logo is custom', () => {
    const originalLogo = window.KOEL.branding.logo
    window.KOEL.branding.logo = 'https://example.com/custom-logo.png'

    const { hasCustomBranding } = useBranding()
    expect(hasCustomBranding).toBe(true)

    window.KOEL.branding.logo = originalLogo
  })

  it('detects no custom branding with defaults', () => {
    const originalLogo = window.KOEL.branding.logo
    const originalCover = window.KOEL.branding.cover
    const originalName = window.KOEL.branding.name
    window.KOEL.branding.logo = ''
    window.KOEL.branding.cover = ''
    window.KOEL.branding.name = 'Koel'

    const { hasCustomBranding } = useBranding()
    expect(hasCustomBranding).toBe(false)

    window.KOEL.branding.logo = originalLogo
    window.KOEL.branding.cover = originalCover
    window.KOEL.branding.name = originalName
  })

  it('identifies koel bird logo correctly', () => {
    const { koelBirdLogo, isKoelBirdLogo } = useBranding()
    expect(isKoelBirdLogo(koelBirdLogo)).toBe(true)
    expect(isKoelBirdLogo('https://example.com/other.png')).toBe(false)
  })
})
