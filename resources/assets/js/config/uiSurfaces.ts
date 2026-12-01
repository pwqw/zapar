export const UiSurface = {
  PLUS_UPGRADE: 'plus_upgrade',
  PLUS_EDITION: 'plus_edition',
  PLUS_ATTRIBUTION: 'plus_attribution',
  PLUS_SUPPORT: 'plus_support',
  PLUS_SPONSORSHIP_BAR: 'plus_sponsorship_bar',
  PLUS_RELEASE_NOTICE: 'plus_release_notice',
} as const

export type UiSurfaceName = (typeof UiSurface)[keyof typeof UiSurface]
