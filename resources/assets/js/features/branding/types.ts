export interface BrandingHasCustom {
  logo: boolean
  cover: boolean
  favicon: boolean
  share_image: boolean
}

export interface BrandingIdentity {
  name: string
  description: string | null
  logo: string
  cover: string
  favicon: string
  favicon_type: string
  share_image: string
  accent_color: string | null
  has_custom: BrandingHasCustom
}

export interface BrandingIdentityPayload {
  name: string
  description: string | null
  accent_color: string | null
  logo?: string | null
  cover?: string | null
  favicon?: string | null
  share_image?: string | null
}
