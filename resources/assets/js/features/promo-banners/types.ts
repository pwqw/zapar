export type Placement = 'about_modal' | 'footer_bar'

export type Audience = 'all' | 'guests' | 'authenticated'

export type QrMode = 'none' | 'generated' | 'uploaded'

export interface Banner {
  id: string
  placement: Placement
  title: string
  body: string
  link_url: string | null
  link_label: string | null
  image: string | null
  image_url: string | null
  qr_mode: QrMode
  qr_image: string | null
  qr_image_url: string | null
  audience: Audience
  starts_at: string | null
  ends_at: string | null
  enabled: boolean
  dismissible: boolean
  content_version: string
}

export interface RuntimeBanner {
  id: string
  placement: Placement
  title: string
  body: string
  link_url: string | null
  link_label: string | null
  image_url: string | null
  qr_mode: QrMode
  qr_image_url: string | null
  dismissible: boolean
  content_version: string
}

export const createEmptyBanner = (): Banner => ({
  id: '',
  placement: 'about_modal',
  title: '',
  body: '',
  link_url: null,
  link_label: null,
  image: null,
  image_url: null,
  qr_mode: 'none',
  qr_image: null,
  qr_image_url: null,
  audience: 'all',
  starts_at: null,
  ends_at: null,
  enabled: false,
  dismissible: true,
  content_version: '',
})
