import koelBirdLogo from '@/../img/logo.svg'
import koelBirdCover from '@/../img/covers/default.svg'
import koelFavicon from '@/../img/favicon.ico'
import koelIcon from '@/../img/icon.png'
import { i18n } from '@/i18n'

export const useBranding = () => {
  const favicon = window.KOEL.branding.favicon || window.KOEL.branding.logo || koelFavicon
  const shareImage = window.KOEL.branding.share_image || window.KOEL.branding.logo || koelIcon
  const description = window.KOEL.branding.description || i18n.global.t('app.tagline')
  const accentColor = window.KOEL.branding.accent_color || null

  const currentBranding: Branding = {
    name: window.KOEL.branding.name,
    logo: window.KOEL.branding.logo || koelBirdLogo,
    cover: window.KOEL.branding.cover || koelBirdCover,
    favicon,
    description,
    share_image: shareImage,
    accent_color: accentColor,
  }

  const isKoelBirdLogo = (logo: string) => logo === koelBirdLogo
  const isKoelBirdCover = (cover: string) => cover === koelBirdCover

  const hasCustomBranding =
    !isKoelBirdLogo(currentBranding.logo) || !isKoelBirdCover(currentBranding.cover) || currentBranding.name !== 'Koel'

  return {
    currentBranding,
    logo: currentBranding.logo,
    cover: currentBranding.cover,
    name: currentBranding.name,
    favicon,
    shareImage,
    description,
    accentColor,
    koelBirdLogo,
    koelBirdCover,
    isKoelBirdLogo,
    isKoelBirdCover,
    hasCustomBranding,
  }
}
