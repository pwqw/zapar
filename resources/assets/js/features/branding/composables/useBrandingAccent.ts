import { themeStore } from '@/stores/themeStore'
import { isHexColor } from '@/utils/color'

export const applyAccentColor = (accentColor: string | null): void => {
  if (!accentColor || !isHexColor(accentColor)) {
    return
  }

  themeStore.setBrandAccentColor(accentColor)
}

export const loadAndApplyBrandingAccent = (): void => {
  applyAccentColor(window.KOEL.branding.accent_color ?? null)
}
