import type { Banner } from '@/features/promo-banners/types'

export type Translate = (key: string) => string

const TITLE_MAX_LENGTH = 120
const BODY_MAX_LENGTH = 1000
const LINK_LABEL_MAX_LENGTH = 60
const IMAGE_MAX_SIZE_IN_BYTES = 5 * 1024 * 1024
const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']
export const IMAGE_ACCEPT = ALLOWED_IMAGE_TYPES.join(',')
const LINK_SCHEME_PATTERN = /^([a-z][a-z0-9+.-]*):/i

export const isAcceptableLink = (value: string) => {
  const link = value.trim()

  if (!link) {
    return true
  }

  if (link.startsWith('//')) {
    return false
  }

  if (link.startsWith('/')) {
    return true
  }

  const scheme = link.match(LINK_SCHEME_PATTERN)?.[1]?.toLowerCase()

  if (scheme !== 'http' && scheme !== 'https') {
    return false
  }

  try {
    new URL(link)
    return true
  } catch {
    return false
  }
}

const dataUrlMimeType = (value: string) => value.match(/^data:([^;,]+)[;,]/)?.[1]?.toLowerCase() ?? ''

const dataUrlByteSize = (value: string) => {
  const payload = value.slice(value.indexOf(',') + 1)
  const padding = payload.endsWith('==') ? 2 : payload.endsWith('=') ? 1 : 0

  return Math.floor((payload.length * 3) / 4) - padding
}

export const isAcceptableImage = (value: string | null) => {
  if (!value || !value.startsWith('data:')) {
    return true
  }

  return ALLOWED_IMAGE_TYPES.includes(dataUrlMimeType(value)) && dataUrlByteSize(value) <= IMAGE_MAX_SIZE_IN_BYTES
}

export const isAcceptableImageFile = (file: File) =>
  ALLOWED_IMAGE_TYPES.includes(file.type.toLowerCase()) && file.size <= IMAGE_MAX_SIZE_IN_BYTES

const hasValidWindow = (banner: Banner) => {
  if (!banner.starts_at || !banner.ends_at) {
    return true
  }

  const startsAt = Date.parse(banner.starts_at)
  const endsAt = Date.parse(banner.ends_at)

  return Number.isNaN(startsAt) || Number.isNaN(endsAt) || endsAt >= startsAt
}

export const validateBanner = (banner: Banner, t: Translate): Record<string, string> => {
  const errors: Record<string, string> = {}

  const title = banner.title.trim()

  if (!title) {
    errors.title = t('promoBanners.error.required')
  } else if (title.length > TITLE_MAX_LENGTH) {
    errors.title = t('promoBanners.error.titleTooLong')
  }

  const body = banner.body.trim()

  if (!body) {
    errors.body = t('promoBanners.error.required')
  } else if (body.length > BODY_MAX_LENGTH) {
    errors.body = t('promoBanners.error.bodyTooLong')
  }

  if (!isAcceptableLink(banner.link_url ?? '')) {
    errors.link_url = t('promoBanners.error.link')
  }

  if ((banner.link_label ?? '').trim().length > LINK_LABEL_MAX_LENGTH) {
    errors.link_label = t('promoBanners.error.labelTooLong')
  }

  if (!isAcceptableImage(banner.image)) {
    errors.image = t('promoBanners.error.image')
  }

  if (banner.qr_mode === 'generated' && (!banner.link_url?.trim() || !isAcceptableLink(banner.link_url))) {
    errors.qr_mode = t('promoBanners.error.qr')
  }

  if (banner.qr_mode === 'uploaded' && !banner.qr_image) {
    errors.qr_image = t('promoBanners.error.qrImage')
  }

  if (!isAcceptableImage(banner.qr_image)) {
    errors.qr_image = t('promoBanners.error.image')
  }

  if (!hasValidWindow(banner)) {
    errors.ends_at = t('promoBanners.error.dates')
  }

  return errors
}
